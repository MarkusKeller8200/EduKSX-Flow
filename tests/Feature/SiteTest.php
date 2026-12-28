<?php

namespace Tests\Feature;

use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\Triggers;
use App\Models\CatalogEntry;
use App\Models\JournalEntry;
use App\Models\ModuleEvent;
use App\Models\Notice;
use App\Models\OperationCall;
use App\Models\Run;
use App\Models\TriggerEvent;
use App\Models\User;
use App\Support\BaseData;
use App\Support\Dates;
use App\Support\Today;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\BuildsRuns;
use Tests\TestCase;

/** Schulhäuser: Wer zugeteilt ist, sieht und bearbeitet nur dessen Abläufe und jene der ganzen Schule (KONZEPT-FLOW 3.7). */
final class SiteTest extends TestCase
{
    use BuildsRuns, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
        $this->user = $this->signIn();
        foreach (['NORD' => 'Schulhaus Nord', 'SUED' => 'Schulhaus Süd', 'ALT' => 'Altes Schulhaus'] as $code => $name) {
            CatalogEntry::query()->create(['catalog' => 'site', 'code' => $code, 'name' => $name, 'data' => [], 'is_active' => $code !== 'ALT', 'position' => 1]);
        }
        app(Directory::class)->flush();
    }

    public function test_account_sees_and_edits_only_its_sites(): void
    {
        $this->template('haus', [$this->step('a')]);
        [$north, $south, $all] = [$this->launch('Nord', 'NORD'), $this->launch('Süd', 'SUED'), $this->launch('Alle', null)];
        foreach ([$north, $south, $all] as $run) {
            Notice::query()->create(['function_code' => 'SV', 'run_id' => $run->id, 'day' => Today::date(), 'text' => "Hinweis {$run->number}"]);
            OperationCall::query()->create(['run_id' => $run->id, 'step_code' => 'a', 'title' => 'Test', 'operation_key' => 'x', 'parameters' => [], 'status' => 'ok', 'day' => Today::date()]);
            TriggerEvent::query()->create(['source' => 'Test', 'template_code' => 'haus', 'run_id' => $run->id, 'outcome' => 'started', 'text' => $run->number, 'day' => Today::date()]);
        }
        $this->assign(['NORD']);

        $this->assertEqualsCanonicalizing([$north->id, $all->id], array_column($this->getJson('/api/v1/runs')->json('data'), 'id'));
        $this->assertEqualsCanonicalizing([$north->id, $all->id], array_column($this->getJson('/api/v1/trigger-events')->json('data'), 'run_id'));
        $this->assertCount(2, $this->getJson('/api/v1/me/tasks')->json('data'));
        $this->assertSame(2, $this->getJson('/api/v1/org/overview')->json('data.active_runs'));
        $this->get('/aufgaben')->assertInertia(fn (AssertableInertia $page) => $page->has('tasks', 2)
            ->where('notices', fn ($notices): bool => $notices->contains('text', "Hinweis {$north->number}") && $notices->doesntContain('run_id', $south->id)));
        $this->get('/protokoll')->assertInertia(fn (AssertableInertia $page) => $page->has('calls.data', 2));
        $this->get('/ausloeser')->assertInertia(fn (AssertableInertia $page) => $page->has('log', 2));

        $this->get("/ablaeufe/{$south->id}")->assertNotFound();
        $this->post("/ablaeufe/{$south->id}/pause", ['reason' => 'Fremdes Haus'])->assertNotFound();
        $this->post("/ablaeufe/{$south->id}/schritte/a/completion")->assertNotFound();
        $this->getJson("/api/v1/runs/{$south->id}")->assertNotFound();
        $this->assertSame('running', $south->refresh()->status);
        $this->post("/ablaeufe/{$north->id}/schritte/a/completion")->assertSessionHasNoErrors();
        $this->assertSame('completed', $north->refresh()->status);
    }

    public function test_start_asks_for_the_site_where_needed(): void
    {
        $this->template('haus', [$this->step('a')]);
        $this->assertNull($this->launch('Ohne Angabe', null)->site_code);
        $this->begin('Altes Haus', 'ALT')->assertSessionHasErrors('site');
        $this->begin('Unbekannt', 'WEST')->assertSessionHasErrors('site');

        $this->assign(['NORD']);
        $this->assertSame('NORD', $this->launch('Einziges Schulhaus', null)->site_code);
        $this->begin('Fremdes Haus', 'SUED')->assertSessionHasErrors('site');

        $this->assign(['NORD', 'SUED']);
        $this->begin('Wählen', null)->assertSessionHasErrors('site');
        $this->assertSame('SUED', $this->launch('Gewählt', 'SUED')->site_code);

        $this->assign(['ALT']);
        $this->begin('Nur inaktiv', null)->assertSessionHasErrors('site');
    }

    public function test_change_of_site_needs_a_reason_and_takes_the_subprocess_along(): void
    {
        $this->template('kind', [$this->step('k')]);
        $this->template('haus', [$this->step('a', ['type' => 'subprocess', 'sub_template' => 'kind'])]);
        $run = $this->launch('Umzug', 'NORD');
        $child = Run::query()->where('parent_run_id', $run->id)->firstOrFail();
        $this->assertSame('NORD', $child->site_code);

        $this->post("/ablaeufe/{$run->id}/site", ['site' => 'SUED'])->assertSessionHasErrors('reason');
        $this->post("/ablaeufe/{$run->id}/site", ['site' => 'SUED', 'reason' => 'Falsch erfasst'])->assertSessionHasNoErrors();
        $this->assertSame(['SUED', 'SUED'], [$run->refresh()->site_code, $child->refresh()->site_code]);
        $entry = JournalEntry::query()->where('run_id', $run->id)->where('entry_type', 'intervention')->firstOrFail();
        $this->assertSame('Schulhaus von «Schulhaus Nord» auf «Schulhaus Süd» geändert.', $entry->text);

        $this->assign(['SUED']);
        $this->post("/ablaeufe/{$run->id}/site", ['site' => 'NORD', 'reason' => 'Fremdes Haus'])->assertSessionHasErrors('site');
        $this->assertSame('SUED', $run->refresh()->site_code);
    }

    public function test_events_and_following_runs_carry_the_site(): void
    {
        $event = ModuleEvent::query()->where('is_active', true)->firstOrFail();
        $this->template('danach', [$this->step('d')], [['type' => 'run_completed', 'template' => 'ereignis', 'offset_days' => 0]]);
        $this->template('ereignis', [$this->step('a')], [['type' => 'module_event', 'module_event' => $event->event_key, 'offset_days' => 0]]);
        $start = fn (string $name, string $site): string => (string) collect(app(Engine::class)->apply(fn (): array => app(Triggers::class)->moduleEvent($event, ['person' => $name, 'schulhaus' => $site])))->firstWhere('template_code', 'ereignis')?->id;
        $run = Run::query()->findOrFail($start('Lea Muster', 'NORD'));
        $this->assertSame('NORD', $run->site_code);
        $this->assertNull(Run::query()->findOrFail($start('Kim Beispiel', 'WEST'))->site_code);

        $this->post("/ablaeufe/{$run->id}/schritte/a/completion")->assertSessionHasNoErrors();
        $this->assertSame('NORD', Run::query()->where('template_code', 'danach')->firstOrFail()->site_code);
    }

    public function test_accounts_keep_inactive_sites_and_used_ones_cannot_be_deleted(): void
    {
        $account = User::factory()->create(['organization_id' => $this->user->organization_id, 'sites' => ['ALT']]);
        $input = ['name' => $account->name, 'role' => 'editor', 'functions' => ['SV'], 'lock_version' => $account->lock_version];
        $this->put("/admin/konten/{$account->id}", $input)->assertSessionHasErrors('sites');
        $this->put("/admin/konten/{$account->id}", [...$input, 'sites' => ['WEST']])->assertSessionHasErrors('sites.0');
        $this->put("/admin/konten/{$account->id}", [...$input, 'sites' => ['ALT']])->assertSessionHasNoErrors();
        $this->assertSame(['ALT'], $account->refresh()->sites);

        $this->delete('/einstellungen/schulhaeuser/'.CatalogEntry::query()->where('code', 'ALT')->firstOrFail()->id)->assertSessionHasErrors('action');
        $this->delete('/einstellungen/schulhaeuser/'.CatalogEntry::query()->where('code', 'NORD')->firstOrFail()->id)->assertSessionHasNoErrors();
        $this->post('/einstellungen/schulhaeuser', ['code' => 'OST', 'name' => 'Schulhaus Ost', 'is_active' => true])->assertSessionHasNoErrors();
        $this->artisan('flow:konto-anlegen', ['email' => 'ost@schule.example', '--funktionen' => 'SV', '--schulhaeuser' => 'OST'])->assertSuccessful();
        $this->assertSame(['OST'], User::query()->where('email', 'ost@schule.example')->firstOrFail()->sites);
        $this->artisan('flow:konto-anlegen', ['email' => 'west@schule.example', '--schulhaeuser' => 'WEST'])->assertFailed();
    }

    /** @param  list<string>  $sites */
    private function assign(array $sites): void
    {
        $this->user->update(['sites' => $sites]);
        $this->app->forgetScopedInstances();
        $this->actingAs($this->user->refresh());
    }

    /** @return TestResponse<Response> */
    private function begin(string $name, ?string $site): TestResponse
    {
        return $this->post('/ablaeufe', ['template' => 'haus', 'site' => $site, 'context' => ['person' => $name, 'stichtag' => Dates::add(Today::date(), 30)]]);
    }

    private function launch(string $name, ?string $site): Run
    {
        $this->begin($name, $site)->assertSessionHasNoErrors();

        return Run::query()->where('template_code', 'haus')->orderByDesc('number')->firstOrFail();
    }
}
