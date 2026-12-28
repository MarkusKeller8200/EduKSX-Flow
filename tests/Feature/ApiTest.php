<?php

namespace Tests\Feature;

use App\Models\ModuleEvent;
use App\Models\ModuleOperation;
use App\Models\Notice;
use App\Models\OperationCall;
use App\Models\OutgoingEvent;
use App\Models\PlannerDate;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Models\User;
use App\Outbox\Delivery;
use App\Privacy\Retention;
use App\Support\BaseData;
use App\Support\DemoData;
use EduKSX\Core\Data\DataChanges;
use EduKSX\Core\Events\Signer;
use EduKSX\Core\Service\ServiceAccounts;
use EduKSX\Core\Testing\SendsPlatformEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** API v1 und Zusammenarbeit mit anderen Modulen. */
final class ApiTest extends TestCase
{
    use RefreshDatabase, SendsPlatformEvents;

    private const KEY = 'nur-fuer-tests-ein-schluessel-mit-genug-zeichen';

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
        config(['flow.events.key' => self::KEY]);
    }

    public function test_run_can_be_started_read_and_paused_with_etag(): void
    {
        $this->signIn('editor');
        $context = ['person' => 'Lea Muster', 'stichtag' => now()->addDays(60)->toDateString(), 'funktion' => 'Klassenlehrperson', 'pensum' => 80];
        $this->postJson('/api/v1/runs/preview', ['template' => 'onboarding', 'context' => $context])->assertOk()->assertJsonPath('data.duplicate', null);
        $id = $this->postJson('/api/v1/runs', ['template' => 'onboarding', 'context' => $context])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/runs', ['template' => 'onboarding', 'context' => $context])->assertConflict()->assertHeader('Content-Type', 'application/problem+json');
        $etag = (string) $this->getJson("/api/v1/runs/{$id}")->assertOk()->headers->get('ETag');
        $this->postJson("/api/v1/runs/{$id}/pause", ['reason' => 'Abklärung'])->assertStatus(428);
        $this->postJson("/api/v1/runs/{$id}/pause", ['reason' => 'Abklärung'], ['If-Match' => $etag])->assertOk()->assertJsonPath('data.status', 'paused');
        $this->postJson("/api/v1/runs/{$id}/resume", ['reason' => 'Geklärt'], ['If-Match' => $etag])->assertStatus(412);
    }

    public function test_module_registers_receives_a_call_and_answers(): void
    {
        config(['flow.gateway' => 'manual', 'flow.events.targets' => 'archive=https://archiv.example/api/v1/platform-events']);
        $token = $this->token(['flow:modules.write', 'flow:operation_calls.write']);
        $this->postJson('/api/v1/modules/archive/registration', ['name' => 'Archiv', 'operations' => [['key' => 'archive.file.open', 'title' => 'Akte eröffnen', 'parameters' => ['person'], 'results' => ['file_number'], 'response_type' => 'callback']], 'events' => []], $token)->assertOk()->assertJsonPath('data.operations.0.key', 'archive.file.open');
        $this->postJson('/api/v1/modules/archive/registration', ['name' => 'Archiv', 'operations' => [['key' => 'core.file.open', 'title' => 'Fremd', 'parameters' => [], 'results' => [], 'response_type' => 'callback']], 'events' => []], $token)->assertUnprocessable();

        $run = $this->runWithCall('archive.file.open');
        $call = OperationCall::query()->where('run_id', $run->id)->where('status', 'accepted')->firstOrFail();
        Http::fake(['archiv.example/*' => Http::sequence()->push('', 503)->push('', 204)]);
        OutgoingEvent::query()->where('type', 'flow.step.escalated')->delete();
        $this->assertSame(0, app(Delivery::class)->run());
        $this->travel(2)->minutes();
        $this->assertSame(1, app(Delivery::class)->run());
        Http::assertSent(fn (Request $r): bool => $r->hasHeader(Signer::HEADER) && ! str_contains($r->body(), 'Lea Muster') && str_contains($r->body(), $call->event_id));
        $this->assertSame(['delivered', 2], [OutgoingEvent::query()->firstOrFail()->status, OutgoingEvent::query()->firstOrFail()->attempts]);

        $this->getJson("/api/v1/operation-calls/{$call->event_id}", $token)->assertOk()->assertJsonPath('data.parameters.person', 'Lea Muster');
        $this->postJson('/api/v1/operation-calls/callback', ['call_id' => $call->event_id, 'values' => ['file_number' => 'A-1']], $token)->assertNoContent();
        $this->assertSame('done', RunStep::query()->where('run_id', $run->id)->where('code', 'ruf')->firstOrFail()->status);
        $this->postJson('/api/v1/operation-calls/callback', ['call_id' => $call->event_id, 'values' => []], $token)->assertConflict();
    }

    public function test_undeliverable_call_fails_the_step(): void
    {
        config(['flow.gateway' => 'manual', 'flow.events.targets' => 'core=https://core.example/events']);
        Http::fake(['*' => Http::response('', 500)]);
        $run = $this->runWithCall((string) ModuleOperation::query()->where('operation_key', 'like', 'core.%')->firstOrFail()->operation_key);
        for ($i = 0; $i <= count(Delivery::BACKOFF); $i++) {
            app(Delivery::class)->run();
            $this->travel(13)->hours();
        }
        $this->assertSame('failed', OutgoingEvent::query()->where('type', 'flow.operation.invoked')->firstOrFail()->status);
        $this->assertSame('failed', RunStep::query()->where('run_id', $run->id)->where('code', 'ruf')->firstOrFail()->status);
    }

    public function test_service_scopes_are_separate(): void
    {
        $this->getJson('/api/v1/deadlines')->assertUnauthorized();
        app(DemoData::class)->install();
        $token = $this->token(['flow:deadlines.read']);
        $response = $this->getJson('/api/v1/deadlines', $token)->assertOk();
        $this->assertNotEmpty($response->json('data'));
        $this->assertStringNotContainsString('Muster', (string) $response->getContent());
        $this->postJson('/api/v1/operation-calls/callback', ['call_id' => '01937a00-0000-7000-8000-000000000009', 'values' => []], $token)->assertForbidden();
    }

    public function test_module_event_starts_runs_only_once(): void
    {
        $trigger = collect(Template::query()->where('status', 'released')->get())->flatMap(fn (Template $t): array => $t->content['triggers'] ?? [])->firstWhere('type', 'module_event');
        $event = ModuleEvent::query()->where('event_key', $trigger['module_event'])->firstOrFail();
        $data = [];
        foreach ($event->payload_fields as $field) {
            $data[$field['key']] = match ($field['type']) {
                'date' => now()->addDays(40)->toDateString(), 'number' => 50, default => $field['options'][0] ?? 'Lea Muster'
            };
        }
        $id = '01937a00-0000-7000-8000-00000000aaaa';
        $this->postPlatformEvent($event->event_key, $data, null, $id)->assertNoContent();
        $count = Run::query()->count();
        $this->assertGreaterThan(0, $count);
        $this->postPlatformEvent($event->event_key, $data, null, $id)->assertNoContent();
        $this->assertSame($count, Run::query()->count());
        $this->postPlatformEvent($event->event_key, $data, null, null, 'falscher-schluessel-falscher-schluessel')->assertUnauthorized();
    }

    public function test_planner_date_and_new_act_version_are_taken_over(): void
    {
        $this->postPlatformEvent('planner.event.changed', ['event_id' => '01937a00-0000-7000-8000-00000000bbbb', 'series_key' => 'test', 'title' => 'Konvent', 'starts_on' => '2030-05-01'])->assertNoContent();
        $this->postPlatformEvent('planner.event.changed', ['event_id' => '01937a00-0000-7000-8000-00000000bbbb', 'series_key' => 'test', 'title' => 'Konvent', 'starts_on' => '2030-05-08'])->assertNoContent();
        $this->assertSame(['2030-05-08'], PlannerDate::query()->where('external_id', '01937a00-0000-7000-8000-00000000bbbb')->pluck('occurs_on')->all());

        $this->postPlatformEvent('codex.act_version.created', ['abbreviation' => 'VSG', 'version' => '125', 'valid_from' => '2030-01-01'])->assertNoContent();
        $this->assertGreaterThan(0, Template::query()->whereNotNull('review_due_reason')->count());
    }

    public function test_retention_removes_old_runs_with_their_history(): void
    {
        app(DemoData::class)->install();
        $count = Run::query()->count();
        $run = Run::query()->firstOrFail();
        $run->update(['status' => 'completed', 'completed_on' => now()->subDays(731)->toDateString()]);
        $this->assertSame(1, app(Retention::class)->run(true)['Abläufe']);
        $this->assertSame($count, Run::query()->count());
        app(Retention::class)->run();
        $this->assertSame($count - 1, Run::query()->count());
        $this->assertSame(0, RunStep::query()->where('run_id', $run->id)->count() + Notice::query()->where('run_id', $run->id)->count() + DB::table(DataChanges::table())->where('subject_id', $run->id)->count());
    }

    public function test_every_table_has_a_retention_rule(): void
    {
        $documented = File::get(base_path('docs/DATENMODELL.md'));
        foreach (array_column(Schema::getTables(), 'name') as $table) {
            if (in_array($table, ['migrations', 'sqlite_sequence', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'], true) || preg_match('/^(service_|security_)/', $table) === 1) {
                continue;
            }
            $this->assertStringContainsString("`{$table}`", $documented, "{$table} fehlt in docs/DATENMODELL.md mit Löschfrist");
        }
    }

    public function test_locked_accounts_are_deleted_with_every_trace(): void
    {
        $user = User::factory()->withTwoFactor()->create(['email' => 'weg@schule.example']);
        $admin = $this->signIn();
        $this->post("/admin/konten/{$user->id}/delete")->assertSessionHasErrors('action');
        $this->post("/admin/konten/{$user->id}/lock")->assertSessionHasNoErrors();
        $this->assertSame(0, app(Retention::class)->run(true)['Gesperrte Konten']);
        $this->post("/admin/konten/{$user->id}/delete")->assertSessionHasNoErrors();
        $this->assertGone($user);

        $old = User::factory()->create(['disabled_at' => now()->subDays(366)]);
        $this->assertSame(1, app(Retention::class)->run()['Gesperrte Konten']);
        $this->assertGone($old);
        $this->assertNotNull($admin->fresh());
    }

    private function assertGone(User $user): void
    {
        $this->assertNull(User::query()->find($user->id));
        $this->assertSame(0, DB::table(DataChanges::table())->where('subject_id', $user->id)->count());
        $this->assertSame(0, DB::table('security_events')->where(fn ($q) => $q->where('actor_id', $user->id)->orWhere('target_id', $user->id)->orWhere('details', 'like', "%{$user->id}%"))->count());
    }

    /** @param  list<string>  $scopes
     * @return array<string, string> */
    private function token(array $scopes): array
    {
        $admin = $this->signIn();
        $accounts = app(ServiceAccounts::class);
        $account = $accounts->create($admin, 'Testmodul', 'Test', $scopes, $admin->organization_id);
        $token = $accounts->createToken($admin, $account, 'Test', 30);
        auth()->guard('web')->logout();

        return ['Authorization' => 'Bearer '.$token['plain']];
    }

    private function runWithCall(string $operation): Run
    {
        $this->signIn('editor');
        $template = Template::query()->where('code', 'onboarding')->firstOrFail();
        $step = [...$template->content['steps'][0], 'code' => 'ruf', 'title' => 'Aufruf', 'type' => 'call', 'operation' => $operation, 'parameters' => ['person' => '{person}'], 'automatic' => true, 'offset_days' => -60, 'predecessors' => [], 'condition' => null];
        TemplateVersion::query()->where('template_id', $template->id)->orderByDesc('version_number')->firstOrFail()->update(['content' => [...$template->content, 'steps' => [$step]]]);
        $template->update(['content' => [...$template->content, 'steps' => [$step]]]);
        $id = $this->postJson('/api/v1/runs', ['template' => 'onboarding', 'context' => ['person' => 'Lea Muster', 'stichtag' => now()->addDays(60)->toDateString(), 'funktion' => 'Klassenlehrperson', 'pensum' => 80]])->assertCreated()->json('data.id');
        auth()->guard('web')->logout();

        return Run::query()->findOrFail($id);
    }
}
