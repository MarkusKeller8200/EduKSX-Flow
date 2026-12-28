<?php

namespace Tests\Feature;

use App\Access\Permissions;
use App\Models\FlowFunction;
use App\Models\FlowModule;
use App\Models\LegalSource;
use App\Models\ModuleEvent;
use App\Models\ResponsibilityTask;
use App\Models\Substitution;
use App\Models\User;
use App\Support\BaseData;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Rechte-Matrix an jeder Adresse, je Rolle erlaubt und verweigert (KONZEPT-FLOW 8: G-07). Die Erwartung steht hier, nicht im Code. */
final class AccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const READER = ['runs.read', 'templates.read', 'logs.read'];

    private const EDITOR = [...self::READER, 'runs.write', 'templates.write', 'catalogs.write'];

    private const ADMIN = [...self::EDITOR, 'administration.access', 'users.manage', 'settings.write', 'persons.read_sensitive'];

    /** Ohne Anmeldung erreichbar: keine Personendaten bzw. eigener Schutz (Signatur, Kennwort) */
    private const PUBLIC = ['.well-known/eduksx-module.json', 'api/docs', 'api/v1/platform-events', 'health', 'metrics', 'robots.txt', 'sitemap.xml', 'storage/{path}', 'up', 'versionen', 'openapi/flow-v1.json', 'hilfe', 'rechtliches', 'datenschutz', 'impressum', 'entwickler', 'ki-hinweise', '{fallbackPlaceholder}'];

    /** Für jedes angemeldete Konto: betrifft nur die eigene Sitzung und das eigene Konto */
    private const OWN = ['abmelden', 'anmelden/wiederherstellungscodes', 'bestaetigen', 'bestaetigen/passkey', 'bestaetigen/passkey/optionen', 'funktion', 'konto', 'konto/passkeys', 'konto/passkeys/optionen', 'konto/passkeys/{passkey}', 'sitemap'];

    /** Regel je Funktion, unabhängig von der Rolle: wer darf mit Bearbeitungsrecht? null = jede Funktion */
    private const FUNCTIONS = [
        'runs.start' => null, 'calls.confirm' => null, 'templates.edit' => ['SV'], 'templates.release' => ['SV', 'RV'], 'steering' => ['SV', 'RV'], 'responsibilities.edit' => ['SV', 'RV'], 'catalogs.edit' => ['SV', 'RV'], 'substitutions.edit' => ['SV', 'SL', 'SPr'], 'triggers.fire' => ['SV', 'ICT'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
    }

    public function test_every_address_is_public_on_purpose_or_protected(): void
    {
        foreach (Router::getRoutes()->getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();
            $uri = $route->uri();
            if (in_array($uri, self::PUBLIC, true) || in_array('guest', $middleware, true)) {
                continue;
            }
            $service = array_any($middleware, fn (mixed $m): bool => is_string($m) && str_starts_with($m, 'eduksx.service-token:flow:'));
            $person = in_array('auth', $middleware, true) && in_array('two-factor', $middleware, true);
            $this->assertTrue($service || $person, "{$uri} ist ohne Schutz");
            $this->assertTrue($service || in_array($uri, self::OWN, true) || self::abilities($route) !== [], "{$uri} verlangt kein Recht");
        }
    }

    /** @param  list<string>  $granted */
    #[DataProvider('roles')]
    public function test_role_reaches_exactly_its_addresses(string $role, array $granted): void
    {
        app(DemoData::class)->install();
        $user = $this->signIn($role);
        $this->withoutMiddleware(ThrottleRequests::class);
        $allowed = $refused = 0;
        foreach (Router::getRoutes()->getRoutes() as $route) {
            $abilities = self::abilities($route);
            if ($abilities === []) {
                continue;
            }
            $user->update(['functions' => [str_starts_with($route->uri(), 'vorgaenge') ? 'ICT' : 'SV']]);
            $method = $route->methods()[0];
            $status = $this->json($method, '/'.$this->address($route))->getStatusCode();
            if (array_diff($abilities, $granted) === []) {
                $allowed++;
                $this->assertNotContains($status, [401, 403, 500], "{$role} {$method} {$route->uri()}");
            } else {
                $refused++;
                $this->assertSame(403, $status, "{$role} {$method} {$route->uri()}");
            }
        }
        $this->assertGreaterThan(20, $allowed);
        $this->assertSame($role === 'admin', $refused === 0);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function roles(): iterable
    {
        yield 'reader' => ['reader', self::READER];
        yield 'editor' => ['editor', self::EDITOR];
        yield 'admin' => ['admin', self::ADMIN];
    }

    public function test_function_limits_what_the_role_allows(): void
    {
        $this->assertSame(array_keys(Permissions::RULES), array_keys(array_replace(Permissions::RULES, self::FUNCTIONS)));
        $this->assertCount(count(self::FUNCTIONS), Permissions::RULES);
        foreach (['reader', 'editor'] as $role) {
            foreach (FlowFunction::query()->where('is_active', true)->where('is_external', false)->pluck('code') as $code) {
                $user = User::factory()->role($role)->functions([$code])->withTwoFactor()->create();
                $this->actingAs($user);
                request()->setUserResolver(fn (): User => $user);
                app()->forgetScopedInstances();
                foreach (self::FUNCTIONS as $rule => $functions) {
                    $expected = $role === 'editor' && ($functions === null || in_array($code, $functions, true));
                    $this->assertSame($expected, app(Permissions::class)->allows($rule), "{$role} {$code} {$rule}");
                }
            }
        }
    }

    public function test_function_rule_applies_to_the_request(): void
    {
        $user = $this->signIn('editor');
        $user->update(['functions' => ['SL']]);
        $this->postJson('/vorlagen/onboarding/release', ['reason' => 'Test'])->assertForbidden();
        $user->update(['functions' => ['RV']]);
        $this->assertNotSame(403, $this->postJson('/vorlagen/onboarding/release', ['reason' => 'Test'])->getStatusCode());
    }

    /** @return list<string> */
    private static function abilities(Route $route): array
    {
        return array_values(array_map(fn (string $m): string => Str::after($m, 'can:'), array_filter($route->gatherMiddleware(), fn (mixed $m): bool => is_string($m) && str_starts_with($m, 'can:'))));
    }

    /** Adresse mit erfundenen Kennungen: Es geht nur um den Zugang, geändert wird nichts. */
    private function address(Route $route): string
    {
        return (string) preg_replace_callback('/\{(\w+)(?::\w+)?\??\}/', fn (array $m): string => match ($m[1]) {
            'template', 'code' => 'onboarding',
            'event' => (string) ModuleEvent::query()->value('event_key'),
            'catalog' => 'funktionen',
            'action' => match (true) {
                str_contains($route->uri(), 'schritte') => 'completion', str_contains($route->uri(), 'ablaeufe') => 'pause', str_contains($route->uri(), 'konten') => 'lock', default => 'review'
            },
            'source' => (string) LegalSource::query()->value('id'),
            'task' => (string) ResponsibilityTask::query()->value('id'),
            'module' => (string) FlowModule::query()->value('id'),
            'substitution' => (string) Substitution::query()->value('id'),
            default => '01937a00-0000-7000-8000-0000000000aa',
        }, $route->uri());
    }
}
