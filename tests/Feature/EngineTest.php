<?php

namespace Tests\Feature;

use App\Engine\ActingAs;
use App\Engine\Engine;
use App\Engine\RunStarter;
use App\Engine\RunState;
use App\Models\FlowModule;
use App\Models\JournalEntry;
use App\Models\Notice;
use App\Models\OperationCall;
use App\Models\Run;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Models\TriggerEvent;
use App\Support\BaseData;
use App\Support\Dates;
use App\Support\Today;
use App\Templates\TemplateCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Regeln des Ablaufmotors (KONZEPT-FLOW 3 und 7) mit erfundenen Vorlagen. */
final class EngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
    }

    public function test_step_becomes_ready_after_its_predecessor(): void
    {
        $state = $this->start([$this->step('a'), $this->step('b', ['predecessors' => ['a']])]);
        $this->assertSame(['a' => 'ready', 'b' => 'waiting'], $this->statuses($state));

        $this->finish($state, 'a');
        $this->assertSame(['a' => 'done', 'b' => 'ready'], $this->statuses($state));

        $this->finish($state, 'b');
        $this->assertSame('completed', $state->run->fresh()?->status);
    }

    public function test_automatic_call_waits_for_its_deadline(): void
    {
        $call = ['type' => 'call', 'operation' => 'core.file.open', 'automatic' => true, 'parameters' => ['person' => '{person}', 'function' => 'x', 'from' => '{stichtag}']];
        $state = $this->start([$this->step('a', [...$call, 'offset_days' => -5]), $this->step('b', [...$call, 'offset_days' => -40])]);
        $this->assertSame(['a' => 'scheduled', 'b' => 'done'], $this->statuses($state));
        $this->assertSame(1, OperationCall::query()->count());

        app(Engine::class)->tick();
        $this->assertSame(1, OperationCall::query()->count(), 'Ein weiterer Lauf ruft nichts doppelt auf.');
    }

    public function test_decision_skips_the_branch_not_taken_and_its_followers(): void
    {
        $state = $this->start([
            $this->step('a', ['type' => 'decision', 'options' => ['ja', 'nein']]),
            $this->step('b', ['predecessors' => ['a'], 'condition' => ['field' => 'a.choice', 'op' => '=', 'value' => 'ja']]),
            $this->step('c', ['predecessors' => ['b']]),
            $this->step('d', ['predecessors' => ['a'], 'condition' => ['field' => 'a.choice', 'op' => '=', 'value' => 'nein']]),
        ]);
        $this->finish($state, 'a', ['choice' => 'nein']);
        $this->assertSame(['a' => 'done', 'b' => 'skipped', 'c' => 'skipped', 'd' => 'ready'], $this->statuses($state));
    }

    public function test_unreachable_module_fails_and_can_be_retried(): void
    {
        FlowModule::query()->where('module_key', 'core')->firstOrFail()->update(['is_reachable' => false]);
        app()->forgetScopedInstances();
        $state = $this->start([$this->step('a', ['type' => 'call', 'operation' => 'core.file.open', 'automatic' => true, 'offset_days' => -60, 'parameters' => ['person' => '{person}', 'function' => 'x', 'from' => '{stichtag}']])]);
        $this->assertSame(['a' => 'failed'], $this->statuses($state));

        FlowModule::query()->where('module_key', 'core')->firstOrFail()->update(['is_reachable' => true]);
        app()->forgetScopedInstances();
        app(Engine::class)->apply(function () use ($state): void {
            $s = RunState::load($state->run->fresh() ?? $state->run);
            app(Engine::class)->retry($s, $s->steps['a'], new ActingAs('ICT', 'Test'));
            $s->save();
        });
        $this->assertSame(['a' => 'done'], $this->statuses($state));
    }

    public function test_missing_value_stops_the_call(): void
    {
        $state = $this->start([$this->step('a', ['type' => 'call', 'operation' => 'core.file.open', 'automatic' => true, 'offset_days' => -60, 'parameters' => ['person' => '{unbekannt}']])]);
        $this->assertSame(['a' => 'failed'], $this->statuses($state));
        $this->assertStringContainsString('person', (string) $state->steps['a']->fresh()?->error);
    }

    public function test_multiple_approval_needs_the_quorum(): void
    {
        $state = $this->start([$this->step('a', ['type' => 'approval', 'approval_roles' => ['SL', 'SV', 'SPr'], 'approval_quorum' => 'majority'])]);
        $this->finish($state, 'a', ['decision' => 'approved'], 'SL');
        $this->assertSame(['a' => 'ready'], $this->statuses($state));
        $this->finish($state, 'a', ['decision' => 'approved'], 'SV');
        $this->assertSame(['a' => 'done'], $this->statuses($state));
        $this->assertSame('approved', $state->steps['a']->fresh()?->result['decision']);
    }

    public function test_four_eyes_needs_a_second_function_and_person(): void
    {
        $state = $this->start([$this->step('a', ['type' => 'approval', 'role' => 'RV', 'responsibility_number' => '3.7'])]);
        $this->finish($state, 'a', ['decision' => 'approved'], 'RV');
        $step = $state->steps['a']->fresh();
        $this->assertSame('ready', $step?->status);
        $this->assertNotSame('RV', $step->role_code);
        $this->finish($state, 'a', ['decision' => 'approved'], $step->role_code);
        $this->assertSame(['a' => 'done'], $this->statuses($state));
    }

    public function test_subprocess_closes_the_step(): void
    {
        $this->template('kind', [$this->step('k')]);
        $state = $this->start([$this->step('a', ['type' => 'subprocess', 'sub_template' => 'kind'])]);
        $this->assertSame(['a' => 'running'], $this->statuses($state));
        $child = RunState::load(Run::query()->where('parent_run_id', $state->run->id)->firstOrFail());
        $this->finish($child, 'k');
        $this->assertSame(['a' => 'done'], $this->statuses($state));
        $this->assertSame('completed', $state->run->fresh()?->status);
    }

    public function test_escalation_is_reported_once(): void
    {
        $state = $this->start([$this->step('a', ['deadline_type' => 'statutory', 'offset_days' => -40])]);
        $before = Notice::query()->count();
        app(Engine::class)->tick();
        $this->assertSame($before, Notice::query()->count());
        $this->assertNotSame([], $state->steps['a']->fresh()?->escalation_levels);
        $this->assertTrue(JournalEntry::query()->where('entry_type', 'escalation')->exists());
    }

    public function test_completed_run_starts_the_following_template_once(): void
    {
        $this->template('danach', [$this->step('x')], [['type' => 'run_completed', 'template' => 'test', 'offset_days' => 10]]);
        $state = $this->start([$this->step('a')]);
        $this->finish($state, 'a');
        $next = Run::query()->where('template_code', 'danach')->get();
        $this->assertCount(1, $next);
        $this->assertSame(Dates::add($state->run->reference_on, 10), $next[0]->reference_on);
        app(Engine::class)->tick();
        $this->assertSame(1, Run::query()->where('template_code', 'danach')->count());
        $this->assertSame(1, TriggerEvent::query()->where('outcome', 'started')->count());
    }

    /**
     * @param  array<string, mixed>  $more
     * @return array<string, mixed>
     */
    private function step(string $code, array $more = []): array
    {
        return ['code' => $code, 'title' => "Schritt {$code}", 'role' => 'SV', 'offset_days' => 0, 'type' => 'task', ...$more];
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @param  list<array<string, mixed>>  $triggers
     */
    private function template(string $code, array $steps, array $triggers = []): void
    {
        $content = ['reference_date_label' => 'Stichtag', 'fields' => [['key' => 'person', 'label' => 'Name', 'type' => 'text', 'options' => [], 'required' => true]], 'steps' => $steps, 'triggers' => $triggers, 'process_owners' => []];
        $template = Template::query()->create(['code' => $code, 'version_number' => 1, 'title' => "Vorlage {$code}", 'template_group' => 'Test', 'status' => 'released', 'process_category' => 'support', 'protection_need' => 'normal', 'origin' => 'own', 'content' => $content]);
        TemplateVersion::query()->create(['template_id' => $template->id, 'version_number' => 1, 'title' => $template->title, 'released_at' => now(), 'change_reason' => 'Test', 'content' => $content]);
        app(TemplateCatalog::class)->flush();
    }

    /** @param  list<array<string, mixed>>  $steps */
    private function start(array $steps): RunState
    {
        $this->template('test', $steps);
        $template = app(TemplateCatalog::class)->find('test');
        $this->assertNotNull($template);

        return app(Engine::class)->apply(fn (): RunState => app(RunStarter::class)->create($template, ['person' => 'Lea Muster', 'stichtag' => Dates::add(Today::date(), 30)]));
    }

    /** @param  array<string, string>  $input */
    private function finish(RunState $state, string $code, array $input = [], string $function = 'SV'): void
    {
        app(Engine::class)->apply(function () use ($state, $code, $input, $function): void {
            $fresh = RunState::load($state->run->fresh() ?? $state->run);
            app(Engine::class)->execute($fresh, $fresh->steps[$code], new ActingAs($function, "Person {$function}"), $input);
            $fresh->save();
        });
    }

    /** @return array<string, string> */
    private function statuses(RunState $state): array
    {
        return RunState::load($state->run)->steps->map(fn ($s): string => $s->status)->all();
    }
}
