<?php

namespace Tests\Feature;

use App\Engine\Directory;
use App\Engine\ResponsibilityChecker;
use App\Models\FlowFunction;
use App\Models\ResponsibilityTask;
use App\Support\BaseData;
use App\Support\Dates;
use App\Support\Today;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Auffälligkeiten im Funktionendiagramm (KONZEPT-FLOW E18): Hinweise, die nichts sperren. */
final class ResponsibilityCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
        $this->signIn();
    }

    public function test_missing_decision_and_execution(): void
    {
        $this->assertSame([], $this->kinds(['SPF' => 'E', 'SL' => 'V']));
        $this->assertSame(['decision'], $this->kinds(['SL' => 'V', 'SV' => 'C']));
        $this->assertSame(['execution'], $this->kinds(['SPF' => 'E', 'SL' => 'M']));
        $this->assertSame(['decision', 'execution'], $this->kinds([]));
        // abgelaufene Befristung und inaktive Funktion zählen nicht
        $this->assertSame(['decision'], $this->kinds(['SPF' => ['competence' => 'E', 'valid_until' => Dates::add(Today::date(), -1)], 'SL' => 'V']));
        $this->assertSame([], $this->kinds(['SPF' => ['competence' => 'E', 'valid_until' => Today::date()], 'SL' => 'V']));
        FlowFunction::query()->where('code', 'SPF')->update(['is_active' => false]);
        app(Directory::class)->flush();
        $this->assertSame(['decision'], $this->kinds(['SPF' => 'E', 'SL' => 'V']));
    }

    public function test_amount_limit_needs_a_next_authority(): void
    {
        $limited = ['competence' => 'E1', 'amount_limit' => 20000];
        $this->assertSame(['decision'], $this->kinds(['RV' => $limited, 'ICT' => 'V']));
        $this->assertSame([], $this->kinds(['RV' => $limited, 'SPF' => 'E2', 'ICT' => 'V']));
    }

    public function test_conflicting_decisions(): void
    {
        $this->assertSame(['conflict'], $this->kinds(['SPF' => 'E', 'SL' => 'E', 'SV' => 'V']));
        $this->assertSame([], $this->kinds(['SPF' => 'E2', 'SL' => 'E1', 'SV' => 'V']));
        $this->assertSame([], $this->kinds(['SPF' => 'E', 'SL' => '(E)', 'SV' => 'V']));
        $this->assertSame([], $this->kinds(['SPF' => 'E', 'SL' => ['competence' => 'E', 'scope' => 'nur eigenes Schulhaus'], 'SV' => 'V']));
    }

    public function test_separation_of_duties(): void
    {
        $this->assertSame(['separation'], $this->kinds(['SL' => 'E/V', 'LP' => 'M']));
        $this->assertSame([], $this->kinds(['SL' => 'E/V', 'RV' => 'C']));
        $this->assertSame([], $this->kinds(['SL' => ['competence' => 'E/V', 'four_eyes' => true]]));
        $this->assertSame([], $this->kinds(['SV' => 'V/C', 'SPF' => 'E']));
    }

    public function test_page_shows_findings_and_saving_stays_possible(): void
    {
        $task = ResponsibilityTask::query()->where('number', '3.10')->firstOrFail();
        $finding = fn (array $tasks): array => collect($tasks)->firstWhere('number', '===', '3.10')['findings'];
        $this->get('/funktionendiagramm')->assertInertia(fn (AssertableInertia $page) => $page->where('tasks', fn ($tasks): bool => $finding($tasks->all()) === [['kind' => 'decision', 'text' => 'Niemand entscheidet.']]));
        $input = ['number' => $task->number, 'title' => $task->title, 'task_area' => $task->task_area];
        $this->put("/funktionendiagramm/{$task->id}", [...$input, 'lock_version' => $task->lock_version, 'assignments' => ['SV' => ['competence' => 'M']]])->assertSessionHasNoErrors();
        $this->put("/funktionendiagramm/{$task->id}", [...$input, 'lock_version' => $task->refresh()->lock_version, 'assignments' => [...$task->assignments, 'SL' => ['competence' => 'E'], 'ICT' => ['competence' => 'A']]])->assertSessionHasNoErrors();
        $this->get('/funktionendiagramm')->assertInertia(fn (AssertableInertia $page) => $page->where('tasks', fn ($tasks): bool => $finding($tasks->all()) === []));
    }

    /**
     * @param  array<string, string|array<string, mixed>>  $assignments
     * @return list<string>
     */
    private function kinds(array $assignments): array
    {
        $task = new ResponsibilityTask(['number' => '99', 'title' => 'Test', 'assignments' => array_map(fn (string|array $a): array => is_string($a) ? ['competence' => $a] : $a, $assignments)]);

        return array_column(app(ResponsibilityChecker::class)->check($task), 'kind');
    }
}
