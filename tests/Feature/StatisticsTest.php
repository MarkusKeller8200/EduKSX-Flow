<?php

namespace Tests\Feature;

use App\Models\CatalogEntry;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Template;
use App\Models\User;
use App\Support\BaseData;
use App\Templates\Statistics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\BuildsRuns;
use Tests\TestCase;

/** Kennzahlen je Vorlage: feste Zeiträume, Mindestzahl, keine Werte zu Personen (KONZEPT-FLOW 3.9). */
final class StatisticsTest extends TestCase
{
    use BuildsRuns, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 10:00:00');
        app(BaseData::class)->install();
        $this->user = $this->signIn();
        $this->user->update(['functions' => ['SV', 'SL']]);
        $this->template('test', [$this->step('a'), $this->step('b', ['offset_days' => 5])]);
    }

    public function test_figures_per_template(): void
    {
        // Dauer 10, 20, 30, 40, 100 Tage; beim letzten ist Schritt b einen Tag zu spät.
        foreach ([10, 20, 30, 40] as $days) {
            $this->ended($days, '2026-06-30');
        }
        $this->ended(100, '2026-06-30', late: true);
        $this->ended(5, '2026-06-30', 'cancelled');
        $this->ended(5, '2025-12-28');   // ein Tag vor dem Zeitraum

        $this->assertSame(['completed' => 5, 'cancelled' => 1, 'median_days' => 30, 'on_time_percent' => 80], $this->figures());
        $this->get('/vorlagen/test')->assertInertia(fn (AssertableInertia $page) => $page->where('statistics.period', ['key' => '12-monate', 'from' => '2025-12-29', 'to' => '2026-12-28'])
            ->where('statistics.figures.completed', 5));
        $this->get('/vorlagen')->assertInertia(fn (AssertableInertia $page) => $page->has('statistics', 1)->where('statistics.test.median_days', 30));
    }

    public function test_skipped_steps_do_not_count_as_late(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->steps($this->ended(10, '2026-06-30', late: true))->where('code', 'b')->update(['status' => 'skipped']);
        }

        $this->assertSame(100, $this->figures()['on_time_percent'] ?? null);
    }

    public function test_too_few_runs_show_no_figure_at_all(): void
    {
        for ($i = 0; $i < Statistics::MINIMUM - 1; $i++) {
            $this->ended(10, '2026-06-30');
        }
        $this->ended(10, '2026-06-30', 'cancelled');

        $this->get('/vorlagen/test')->assertInertia(fn (AssertableInertia $page) => $page->where('statistics.figures', null)->where('statistics.minimum', 5));
        $this->get('/vorlagen')->assertInertia(fn (AssertableInertia $page) => $page->has('statistics', 0));
    }

    public function test_only_two_fixed_periods(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->ended(10, '2025-03-31');
        }

        $this->get('/vorlagen/test?zeitraum=vorjahr')->assertInertia(fn (AssertableInertia $page) => $page->where('statistics.period', ['key' => 'vorjahr', 'from' => '2025-01-01', 'to' => '2025-12-31'])->where('statistics.figures.completed', 5));
        $this->get('/vorlagen/test?zeitraum=2025-03-31')->assertInertia(fn (AssertableInertia $page) => $page->where('statistics.period.key', '12-monate')->where('statistics.figures', null));
    }

    public function test_only_who_edits_templates_of_the_whole_school_sees_them(): void
    {
        $this->post('/funktion', ['code' => 'SL'])->assertRedirect();
        $this->app->forgetScopedInstances();
        foreach (['/vorlagen', '/vorlagen/test'] as $url) {
            $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('statistics', null));
        }

        $this->post('/funktion', ['code' => 'SV'])->assertRedirect();
        CatalogEntry::query()->create(['catalog' => 'site', 'code' => 'NORD', 'name' => 'Schulhaus Nord', 'data' => [], 'is_active' => true, 'position' => 1]);
        $this->user->update(['sites' => ['NORD']]);
        $this->app->forgetScopedInstances();
        $this->actingAs($this->user->refresh());
        foreach (['/vorlagen', '/vorlagen/test'] as $url) {
            $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('statistics', null));
        }
    }

    /** @return array<string, int>|null */
    private function figures(): ?array
    {
        return app(Statistics::class)->figures(Statistics::period(null))[Template::query()->where('code', 'test')->firstOrFail()->id] ?? null;
    }

    /** Beendeter Ablauf mit dem Abschluss am Tag der letzten Frist, auf Wunsch einen Tag zu spät. */
    private function ended(int $days, string $on, string $status = 'completed', bool $late = false): Run
    {
        $run = $this->startTemplate('test')->run;
        $day = fn (int $offset): string => date('Y-m-d', (int) strtotime("{$on} {$offset} days"));
        $this->steps($run)->update(['status' => 'done', 'done_on' => $on]);
        $this->steps($run)->where('code', 'a')->update(['done_on' => $day(-5)]);
        $run->update(['status' => $status, 'started_on' => $day(-$days), 'reference_on' => $day($late ? -6 : -5), $status === 'completed' ? 'completed_on' : 'cancelled_on' => $on]);
        if ($late) {
            $this->steps($run)->where('code', 'a')->update(['done_on' => $day(-6)]);
        }

        return $run;
    }

    /** @return Builder<RunStep> */
    private function steps(Run $run): Builder
    {
        return RunStep::query()->where('run_id', $run->id);
    }
}
