<?php

namespace App\Http\Middleware;

use App\Access\ActiveFunction;
use App\Access\Permissions;
use App\Engine\Directory;
use App\Models\Notice;
use App\Models\User;
use App\Support\Appearance;
use App\Support\AppVersion;
use App\Support\Today;
use Closure;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Platform\ModuleList;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    /** Seiten mit Anmeldung nie zwischenspeichern: «Zurück» nach dem Abmelden zeigte sonst die alte Seite. */
    public function handle(Request $request, Closure $next): Response
    {
        $signedIn = $request->user() !== null;
        $response = parent::handle($request, $next);
        if ($signedIn && ($response->headers->has('X-Inertia') || str_starts_with((string) $response->headers->get('Content-Type'), 'text/html'))) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => $user instanceof User ? fn (): array => $this->auth($user) : null,
            'today' => fn (): array => ['date' => Today::date(), 'simulated' => Today::isSimulated(), 'can_simulate' => $user instanceof User && Today::simulationEnabled()],
            'flash' => ['status' => $request->hasSession() ? $request->session()->get('status') : null],
            'footer' => fn (): array => self::footer(),
            'appearance' => fn (): array => Appearance::current(),
            'modules' => fn (): array => $user instanceof User ? array_map(fn (array $m): array => ['key' => $m['module'], ...array_diff_key($m, ['module' => true])], ModuleList::build()) : [],
            'organization' => fn (): string => $user instanceof User ? app(Settings::class)->string('operator.name') : '',
        ];
    }

    /** @return array<string, mixed> */
    private function auth(User $user): array
    {
        $function = app(ActiveFunction::class);
        $directory = app(Directory::class);
        $code = $function->code();

        return [
            'user' => ['name' => $user->name, 'role' => User::ROLES[$user->role] ?? $user->role],
            'can' => app(Permissions::class)->map(),
            'function' => $code === null ? null : ['code' => $code, 'name' => $directory->name($code)],
            'passkeys' => Passkeys::count($user->id),
            'functions' => array_map(fn (string $c): array => ['code' => $c, 'name' => $directory->name($c)], $function->available()),
            'notices' => $code === null ? 0 : Notice::query()->where('function_code', $code)->where('day', '>=', now()->subDays(7)->toDateString())->count(),
        ];
    }

    /** @return array<string, mixed> Angaben für AppFooter aus @eduksx/ui */
    public static function footer(): array
    {
        $settings = app(Settings::class);
        $version = AppVersion::current();
        $repository = rtrim((string) config('flow.footer.repository'), '/');
        $links = [
            ['label' => 'Impressum', 'href' => '/impressum'],
            ['label' => 'KI-Hinweise', 'href' => '/ki-hinweise'],
            ['label' => 'Entwickler', 'href' => '/entwickler'],
            ['label' => 'API', 'href' => '/api/docs'],
            ['label' => 'Sitemap', 'href' => '/sitemap'],
            ['label' => 'Keine offenen Daten', 'href' => '/rechtliches#daten'],
        ];
        foreach (['links.pages' => 'GitHub Pages', 'links.donate' => 'Spenden'] as $key => $label) {
            $href = $settings->string($key);
            if ($href !== '') {
                $links[] = ['label' => $label, 'href' => $href, 'external' => true];
            }
        }
        $issues = $settings->string('links.issues');

        return [
            'version' => $version['version'],
            'stage' => $version['stage'],
            'build' => $version['stage'] === 'stabil' || $version['build'] === null ? null : substr($version['build'], 0, 7),
            'versionHref' => '/versionen',
            'helpHref' => '/hilfe',
            'privacyHref' => '/datenschutz',
            'legalHref' => '/rechtliches',
            'sourceUrl' => $repository.'/tree/'.AppVersion::ref(),
            'issuesUrl' => $issues !== '' ? $issues : null,
            'links' => $links,
        ];
    }
}
