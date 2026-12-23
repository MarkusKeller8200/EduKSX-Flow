<?php

namespace Tests\Feature;

use App\Engine\ActingAs;
use App\Engine\Engine;
use App\Engine\EngineError;
use App\Engine\Interventions;
use App\Engine\RunStarter;
use App\Engine\RunState;
use App\Engine\Triggers;
use App\Models\ModuleEvent;
use App\Models\Notice;
use App\Models\PlannerDate;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Template;
use App\Models\TriggerEvent;
use App\Support\BaseData;
use App\Support\Dates;
use App\Support\Today;
use App\Templates\Finding;
use App\Templates\Steering;
use App\Templates\TemplateCatalog;
use App\Templates\TemplateChecker;
use App\Templates\TemplateDiff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Vorlagenlenkung, Auslöser und Eingriffe mit dem Grundbestand. */
final class SteeringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
    }

    public function test_base_templates_pass_the_check(): void
    {
        $errors = [];
        foreach (Template::query()->where('status', 'released')->get() as $template) {
            foreach (app(TemplateChecker::class)->check($template->code, $template->content) as $finding) {
                if ($finding->isError) {
                    $errors[] = "{$template->code}: {$finding->text}";
                }
            }
        }
        $this->assertSame([], $errors);
    }

    public function test_every_base_template_can_be_started(): void
    {
        $engine = app(Engine::class);
        foreach (app(TemplateCatalog::class)->released() as $template) {
            $state = $engine->apply(fn (): RunState => app(RunStarter::class)->create($template, [...$template->defaults(), 'person' => 'Lea Muster']));
            $this->assertNotEmpty($state->steps, $template->code);
        }
        $this->assertSame([], RunStep::query()->where('status', 'failed')->pluck('error', 'code')->all());
    }

    public function test_check_finds_cycles_and_unknown_placeholders(): void
    {
        $step = fn (string $code, array $more): array => ['code' => $code, 'title' => $code, 'role' => 'SV', 'offset_days' => 0, 'type' => 'task', 'source' => 'Test', ...$more];
        $content = ['fields' => [['key' => 'person'], ['key' => 'stichtag']], 'steps' => [
            $step('a', ['predecessors' => ['b']]), $step('b', ['predecessors' => ['a']]),
            $step('c', ['type' => 'call', 'operation' => 'core.file.open', 'parameters' => ['person' => '{name}', 'function' => 'x']]),
            $step('d', ['deadline_type' => 'statutory']),
        ]];
        $text = implode("\n", array_map(fn (Finding $f): string => $f->text, app(TemplateChecker::class)->check('x', $content)));
        foreach (['Kreis', '{name}', '«from»', 'Paragrafen'] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
    }

    public function test_change_to_released_template_becomes_a_draft_and_running_runs_stay(): void
    {
        $template = Template::query()->where('code', 'offboarding')->firstOrFail();
        $version = $template->version_number;
        $run = $this->startRun('offboarding');
        $content = $template->content;
        $content['steps'][0]['title'] = 'Geändert';
        $steering = app(Steering::class);
        $steering->saveContent($template, $content);
        $this->assertSame(['draft', $version + 1], [$template->status, $template->version_number]);
        $this->assertNotSame('Geändert', $run->steps->first()?->title);
        $this->assertSame($version, app(TemplateCatalog::class)->find('offboarding')?->version, 'Bis zur Freigabe gilt die alte Fassung.');

        $steering->release($template, 'Test', new ActingAs('RV', 'Test'));
        $this->assertSame($version + 1, app(TemplateCatalog::class)->find('offboarding')?->version);
    }

    public function test_library_update_keeps_local_changes(): void
    {
        $steering = app(Steering::class);
        $template = Template::query()->where('code', 'onboarding')->firstOrFail();
        $standard = $steering->library()['onboarding'];
        $first = TemplateDiff::merge($template->origin_base['steps'] ?? [], $standard['content']['steps'], $template->content['steps']);
        $this->assertNotEmpty($first['changed']);
        $code = $first['changed'][0]['code'];
        $content = $template->content;
        foreach ($content['steps'] as &$step) {
            if ($step['code'] === $code) {
                $step['offset_days'] = -99;
                $step['title'] = 'Lokal angepasst';
            }
        }
        unset($step);
        $steering->saveContent($template, $content);
        $steering->adopt('onboarding');
        $steps = collect($template->fresh()?->content['steps'])->keyBy('code');
        $this->assertSame('Lokal angepasst', $steps[$code]['title']);
        $this->assertSame(-99, $steps[$code]['offset_days']);
        $this->assertNull($steering->updatePlan($template->fresh() ?? $template, $standard));
    }

    public function test_changed_paragraph_makes_only_citing_templates_due_and_only_once(): void
    {
        $steering = app(Steering::class);
        $this->assertTrue(Steering::cites('GG', 'GG § 18 Abs. 2; Checkliste', '§ 18'));
        $this->assertFalse(Steering::cites('GG', 'GG § 180', '§ 18'));
        $this->assertFalse(Steering::cites('GG', 'VGG § 18'));
        $event = (string) Str::uuid7();
        $affected = $steering->sourceChanged('VVO', 'new_version', null, null, null, $event);
        $this->assertNotEmpty($affected);
        $this->assertSame(count($affected), Template::query()->whereNotNull('review_due_reason')->count());
        $notices = Notice::query()->count();
        $this->assertSame([], $steering->sourceChanged('VVO', 'new_version', null, null, null, $event));
        $this->assertSame($notices, Notice::query()->count());
    }

    public function test_module_event_starts_once(): void
    {
        $event = ModuleEvent::query()->where('event_key', 'staffing.employment.approved')->firstOrFail();
        $data = ['person' => 'Lea Muster', 'funktion' => 'Lehrperson', 'pensum' => '80', 'stichtag' => Dates::add(Today::date(), 90), 'ahv' => 'nicht speichern'];
        $fire = fn (string $id): array => app(Engine::class)->apply(fn (): array => app(Triggers::class)->moduleEvent($event, $data, $id));
        $runs = $fire('e1');
        $this->assertCount(1, $runs);
        $this->assertArrayNotHasKey('ahv', $runs[0]->context);
        $this->assertCount(0, $fire('e1'));
        $this->assertCount(0, $fire('e2'), 'Gleiche Person und gleicher Stichtag gelten als doppelt.');
        $this->assertSame(2, TriggerEvent::query()->where('outcome', 'duplicate')->count());
    }

    public function test_planner_date_starts_when_the_first_step_is_due(): void
    {
        $catalog = app(TemplateCatalog::class);
        [$template, $trigger] = $catalog->withTrigger('planner_date')[0];
        $date = PlannerDate::query()->create(['external_id' => (string) Str::uuid7(), 'series_key' => $trigger['series_key'], 'title' => 'Sitzung', 'occurs_on' => Dates::add(Today::date(), $template->leadDays() + 1), 'is_cancelled' => false]);
        $tick = fn () => app(Engine::class)->apply(fn () => app(Triggers::class)->plannerDates());
        $tick();
        $this->assertSame(0, Run::query()->count());
        $date->update(['occurs_on' => Dates::add(Today::date(), $template->leadDays())]);
        $tick();
        $tick();
        $this->assertSame(1, Run::query()->where('template_code', $template->code)->count());
    }

    public function test_interventions(): void
    {
        $state = $this->startRun('offboarding');
        $by = new ActingAs('SV', 'Test');
        $i = app(Interventions::class);
        $first = $state->steps->first();
        $this->assertNotNull($first);
        $i->pause($state, 'Test', $by);
        $state->save();
        $before = $state->steps->map(fn ($s): string => $s->status)->all();
        app(Engine::class)->tick();
        $this->assertSame($before, RunState::load($state->run)->steps->map(fn ($s): string => $s->status)->all());
        $i->resume($state, 'Test', $by);
        $date = Dates::add($state->run->reference_on, 14);
        $i->moveReferenceDate($state, $date, 'Test', $by);
        $this->assertSame(Dates::add($date, $first->offset_days), $state->dueOn($first));
        $i->skip($state, $first, 'Test', $by);
        $i->reopen($state, $first, 'Test', $by);
        $this->assertSame('waiting', $first->status);
        $added = $i->addStep($state, ['title' => 'Zusatz', 'type' => 'task', 'role' => 'SL', 'due_on' => $date, 'after' => $first->code], 'Test', $by);
        $this->assertSame($first->position + 1, $added->position);
        $i->cancel($state, 'Test', $by);
        $this->assertTrue($state->steps->every(fn ($s): bool => in_array($s->status, ['done', 'skipped', 'cancelled'], true)));
        $this->expectException(EngineError::class);
        $i->pause($state, 'Test', $by);
    }

    private function startRun(string $code): RunState
    {
        $template = app(TemplateCatalog::class)->find($code);
        $this->assertNotNull($template);

        $state = app(Engine::class)->apply(fn (): RunState => app(RunStarter::class)->create($template, [...$template->defaults(), 'person' => 'Lea Muster']));

        return RunState::load($state->run->fresh() ?? $state->run);
    }
}
