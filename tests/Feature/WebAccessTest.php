<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\PublicPageController;
use App\Models\FlowFunction;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Substitution;
use App\Models\Template;
use App\Models\User;
use App\Support\BaseData;
use App\Support\DemoData;
use App\Support\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Seiten und Berechtigungen über HTTP. */
final class WebAccessTest extends TestCase
{
    use RefreshDatabase;

    private const INTERNAL = ['/', '/aufgaben', '/ablaeufe', '/ablaeufe/neu', '/ablaeufe/neu/onboarding', '/stellvertretungen', '/vorlagen', '/vorlagen/onboarding', '/prozesse', '/reviews', '/bibliothek', '/rechtsgrundlagen', '/vorgaenge', '/funktionendiagramm', '/ausloeser', '/protokoll', '/sitemap'];

    private const ADMIN = ['/admin', '/admin/system', '/admin/sicherheitsprotokoll', '/admin/konten', '/admin/modulzugaenge', '/admin/einstellungen'];

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
    }

    public function test_public_pages_need_no_account(): void
    {
        foreach ([...array_keys(PublicPageController::PAGES), 'versionen', 'api/docs', 'anmelden'] as $path) {
            $this->get("/{$path}")->assertOk();
        }
        $this->get('/openapi/flow-v1.json')->assertOk()->assertJsonPath('info.x-eduksx-module', 'flow');
    }

    /** Cookies gelten auf localhost für alle Ports: Mit dem gleichen Namen melden sich die Module gegenseitig ab. */
    public function test_session_cookie_and_title_carry_the_module_name(): void
    {
        $this->get('/anmelden')->assertCookie('eduksx-flow-session')->assertSee('<title>EduKSX-Flow</title>', false);
    }

    public function test_module_list_is_only_visible_after_sign_in(): void
    {
        config(['eduksx.modules' => [['module' => 'codex', 'name' => 'Codex', 'url' => 'https://codex.example.ch']]]);
        $this->get('/hilfe')->assertInertia(fn (AssertableInertia $page) => $page->where('modules', []));
        $this->signIn();
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('modules.0.key', 'codex')->where('modules.0.url', 'https://codex.example.ch'));
    }

    public function test_internal_pages_need_an_account(): void
    {
        foreach ([...self::INTERNAL, ...self::ADMIN] as $path) {
            $this->get($path)->assertRedirect('/anmelden');
        }
        $this->getJson('/api/v1/runs')->assertUnauthorized();
    }

    public function test_every_page_opens_for_the_administration(): void
    {
        app(DemoData::class)->install();
        $this->signIn();
        $catalogs = array_map(fn (string $c): string => "/einstellungen/{$c}", array_keys(CatalogController::CATALOGS));
        $runs = Run::query()->pluck('id')->map(fn (string $id): string => "/ablaeufe/{$id}")->all();
        $templates = Template::query()->pluck('code')->map(fn (string $c): string => "/vorlagen/{$c}")->all();
        foreach ([...self::INTERNAL, ...self::ADMIN, ...$catalogs, ...$runs, ...$templates] as $path) {
            $this->assertSame(200, $this->get($path)->getStatusCode(), $path);
        }
    }

    public function test_reader_sees_but_cannot_change(): void
    {
        $this->signIn('reader');
        $this->get('/vorlagen')->assertOk();
        $this->get('/ablaeufe/neu')->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->post('/ablaeufe', ['template' => 'onboarding'])->assertRedirect()->assertSessionHasErrors('action');
        $this->assertSame(0, Run::query()->count());
    }

    public function test_only_involved_functions_see_a_run(): void
    {
        app(DemoData::class)->install();
        $involved = (string) json_encode([RunStep::query()->get(['role_code', 'informed', 'approval_roles']), Run::query()->pluck('process_owners'), Substitution::query()->pluck('substitute_code')]);
        $code = (string) FlowFunction::query()->pluck('code')->first(fn (string $c): bool => ! in_array($c, ['SV', 'SL'], true) && ! str_contains($involved, "\"{$c}\""));
        $this->assertNotSame('', $code);
        $user = $this->signIn('editor');
        $user->update(['functions' => [$code]]);
        $this->get('/ablaeufe/'.Run::query()->firstOrFail()->id)->assertNotFound();
        $this->get('/ablaeufe')->assertInertia(fn (AssertableInertia $page) => $page->where('runs', []));
    }

    public function test_start_warns_about_a_duplicate(): void
    {
        $this->signIn('editor');
        $input = ['template' => 'onboarding', 'context' => ['person' => 'Lea Muster', 'stichtag' => now()->addDays(60)->toDateString(), 'funktion' => 'Klassenlehrperson', 'pensum' => 80]];
        $this->post('/ablaeufe', $input)->assertSessionHasNoErrors()->assertRedirect('/ablaeufe/'.Run::query()->firstOrFail()->id);
        $this->post('/ablaeufe', $input)->assertSessionHasErrors('action');
        $this->post('/ablaeufe', [...$input, 'confirm_duplicate' => true])->assertSessionHasNoErrors();
        $this->assertSame(2, Run::query()->count());
    }

    public function test_step_is_completed_and_intervention_needs_a_reason(): void
    {
        app(DemoData::class)->install();
        $user = $this->signIn('editor');
        $step = RunStep::query()->where('status', 'ready')->where('step_type', 'evidence')->first();
        $this->assertNotNull($step);
        $user->update(['functions' => [$step->role_code]]);
        $this->post("/ablaeufe/{$step->run_id}/schritte/{$step->code}/completion", ['evidence' => 'Ablage A-1'])->assertSessionHasNoErrors();
        $this->assertSame('done', $step->refresh()->status);

        $run = Run::query()->findOrFail($step->run_id);
        $user->update(['functions' => [$run->process_owners[0]]]);
        $this->post("/ablaeufe/{$run->id}/pause", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/ablaeufe/{$run->id}/pause", ['reason' => 'Abklärung nötig'])->assertSessionHasNoErrors();
        $this->assertSame('paused', $run->refresh()->status);
    }

    public function test_changes_to_accounts_need_a_fresh_second_factor(): void
    {
        $this->signIn();
        $this->withSession(['flow.two_factor.step_up_at' => null])->travel(30)->minutes();
        $this->post('/admin/konten', ['name' => 'Neu', 'email' => 'neu@schule.example', 'role' => 'reader', 'functions' => []])->assertRedirect('/bestaetigen');
        $this->assertSame(0, User::query()->where('email', 'neu@schule.example')->count());
    }

    public function test_other_organisation_stays_invisible(): void
    {
        app(DemoData::class)->install();
        $count = Run::query()->count();
        $other = '01937a00-0000-7000-8000-0000000000ff';
        Organization::run($other, function (): void {
            app(BaseData::class)->install();
            $this->assertSame(0, Run::query()->count());
            app(DemoData::class)->install();
        });
        $foreign = Organization::run($other, fn (): string => Run::query()->firstOrFail()->id);
        $this->signIn();
        $this->get("/ablaeufe/{$foreign}")->assertNotFound();
        $this->getJson("/api/v1/runs/{$foreign}")->assertNotFound();
        $this->assertSame($count, Run::query()->count());
    }
}
