<?php

namespace Tests\Feature;

use App\Engine\ActingAs;
use App\Engine\Engine;
use App\Engine\EngineError;
use App\Engine\Interventions;
use App\Engine\OperationGateway;
use App\Engine\RunState;
use App\Models\FlowModule;
use App\Models\JournalEntry;
use App\Models\ModuleOperation;
use App\Models\Notice;
use App\Models\OperationCall;
use App\Models\Run;
use App\Models\RunStep;
use App\Support\BaseData;
use App\Support\Dates;
use App\Support\Organization;
use App\Support\Today;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use PDO;
use RuntimeException;
use Tests\Concerns\BuildsRuns;
use Tests\TestCase;

/** Zuverlässigkeit des Motors und Szenarien der Stufe 1 (KONZEPT-FLOW 8: FLW-P-04 und FLW-P-10). */
final class EngineReliabilityTest extends TestCase
{
    use BuildsRuns, RefreshDatabase;

    private const CALL = ['type' => 'call', 'operation' => 'core.file.open', 'automatic' => true, 'parameters' => ['person' => '{person}', 'function' => 'x', 'from' => '{stichtag}']];

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
    }

    /** Vier echte Prozesse gleichzeitig auf einer eigenen Datenbank: Jeder fällige Aufruf geht genau einmal hinaus. */
    public function test_parallel_workers_call_nothing_twice(): void
    {
        $file = sys_get_temp_dir().'/flow-parallel-'.bin2hex(random_bytes(4)).'.sqlite';
        File::put($file, '');
        $env = ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $file, 'DB_URL' => '', 'CACHE_STORE' => 'database', 'APP_ENV' => 'testing'];
        $artisan = fn (string ...$command): array => [PHP_BINARY, base_path('artisan'), ...$command];
        try {
            foreach ([['migrate', '--force'], ['flow:grundbestand'], ['flow:demo']] as $command) {
                $result = Process::env($env)->run($artisan(...$command));
                $this->assertTrue($result->successful(), $result->output().$result->errorOutput());
            }
            $db = new PDO('sqlite:'.$file);
            // alle offenen automatischen Aufrufe werden auf einen Schlag fällig
            $due = (int) $db->exec("update run_steps set offset_days = -4000, predecessors = '[]', condition = null where status in ('waiting', 'scheduled') and step_type = 'call' and is_automatic = 1 and is_manual_only = 0 and run_id in (select id from runs where status = 'running')");
            $this->assertGreaterThan(2, $due);
            $count = fn (string $sql): int => (int) ($db->query($sql) ?: null)?->fetchColumn();
            $before = $count('select count(*) from operation_calls');
            $workers = array_map(fn (): object => Process::env($env)->start($artisan('flow:motor')), range(1, 4));
            foreach ($workers as $worker) {
                $result = $worker->wait();
                $this->assertTrue($result->successful(), $result->output().$result->errorOutput());
            }
            $this->assertGreaterThanOrEqual($before + $due, $count('select count(*) from operation_calls'));
            // «callback» ist die Rückmeldung zum gleichen Aufruf, kein zweiter
            $twice = $db->query("select run_id, step_code, group_concat(status) from operation_calls where status <> 'callback' group by run_id, step_code having count(*) > 1") ?: null;
            $this->assertSame([], $twice?->fetchAll(PDO::FETCH_NUM));
        } finally {
            File::delete([$file, $file.'-wal', $file.'-shm']);
        }
    }

    public function test_crash_in_the_middle_leaves_no_half_state_and_the_next_run_catches_up(): void
    {
        $this->failOnce();
        $state = $this->start([$this->step('a', [...self::CALL, 'offset_days' => -40])]);
        $this->assertSame(['a' => 'waiting'], $this->statuses($state));
        $this->assertSame(0, OperationCall::query()->count());

        app(Engine::class)->tick();
        app(Engine::class)->tick();
        $this->assertSame(['a' => 'done'], $this->statuses($state));
        $this->assertSame(1, OperationCall::query()->count());
    }

    public function test_broken_run_does_not_stop_the_others(): void
    {
        $broken = $this->start([$this->step('a')]);
        RunStep::query()->where('run_id', $broken->run->id)->toBase()->update(['predecessors' => '"kaputt"']);
        Log::spy();
        $this->template('gut', [$this->step('b', [...self::CALL, 'offset_days' => -40])]);
        $good = $this->startTemplate('gut');
        app(Engine::class)->tick();
        $this->assertSame(['b' => 'done'], $this->statuses($good));
        $this->assertSame(1, Notice::query()->where('function_code', 'ICT')->where('run_id', $broken->run->id)->count(), 'Die ICT erfährt es einmal je Tag.');
        Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $message === 'flow.run_broken' && ! str_contains((string) json_encode($context), 'Muster'));
    }

    public function test_lock_left_by_a_crash_is_reported_and_expires(): void
    {
        Sleep::fake(syncWithCarbon: true);
        $this->travelTo(now());
        Cache::lock('flow-engine:'.Organization::id(), Engine::LOCK_SECONDS)->get();
        try {
            app(Engine::class)->tick();
            $this->fail('Zwei Läufe gleichzeitig.');
        } catch (EngineError $e) {
            $this->assertStringContainsString('nochmals versuchen', $e->getMessage());
        }
        $this->travel(Engine::LOCK_SECONDS + 1)->seconds();
        app(Engine::class)->tick();
    }

    public function test_call_sends_and_records_only_what_the_operation_names(): void
    {
        $operation = ModuleOperation::query()->where('operation_key', 'core.file.open')->firstOrFail();
        $named = array_map(strval(...), array_values($operation->parameters));
        $state = $this->start([$this->step('a', [...self::CALL, 'offset_days' => -60, 'parameters' => [...array_fill_keys($named, 'x'), 'birthday' => '1.1.2000']])]);
        $call = OperationCall::query()->where('run_id', $state->run->id)->firstOrFail();
        $this->assertEqualsCanonicalizing($named, array_keys($call->parameters));
        $this->assertArrayNotHasKey('birthday', RunStep::query()->where('run_id', $state->run->id)->firstOrFail()->parameters ?? []);
    }

    public function test_unreachable_module_stops_only_its_own_steps(): void
    {
        $other = ModuleOperation::query()->where('operation_key', 'not like', 'core.%')->firstOrFail();
        FlowModule::query()->where('module_key', 'core')->firstOrFail()->update(['is_reachable' => false]);
        app()->forgetScopedInstances();
        $state = $this->start([
            $this->step('a', [...self::CALL, 'offset_days' => -60]),
            $this->step('b', [...self::CALL, 'operation' => $other->operation_key, 'parameters' => [], 'offset_days' => -60]),
            $this->step('c'),
            $this->step('d', ['predecessors' => ['a']]),
        ]);
        $this->assertSame(['a' => 'failed', 'b' => 'done', 'c' => 'ready', 'd' => 'waiting'], $this->statuses($state));
    }

    public function test_pause_stops_calls_and_escalation_until_resumed(): void
    {
        $state = $this->start([$this->step('a', [...self::CALL, 'offset_days' => -29]), $this->step('b', ['deadline_type' => 'statutory', 'offset_days' => -23])]);
        $this->assertSame(['a' => 'scheduled', 'b' => 'ready'], $this->statuses($state));
        $this->intervene($state, fn (Interventions $i, RunState $s) => $i->pause($s, 'Test', $this->by()));
        $levels = $state->steps['b']->fresh()?->escalation_levels;
        $this->travel(20)->days();
        app(Engine::class)->tick();
        $this->assertSame(0, OperationCall::query()->count());
        $this->assertSame($levels, $state->steps['b']->fresh()?->escalation_levels);

        $this->intervene($state, fn (Interventions $i, RunState $s) => $i->resume($s, 'Test', $this->by()));
        $this->assertSame(1, OperationCall::query()->count());
        $this->assertNotSame($levels, $state->steps['b']->fresh()?->escalation_levels);
    }

    public function test_moved_reference_date_moves_open_steps_only(): void
    {
        $state = $this->start([$this->step('a'), $this->step('b', [...self::CALL, 'offset_days' => -5])]);
        $this->finish($state, 'a');
        $day = $state->steps['a']->fresh()?->done_on;
        $this->intervene($state, fn (Interventions $i, RunState $s) => $i->moveReferenceDate($s, Dates::add(Today::date(), 5), 'Test', $this->by()));
        $this->assertSame(['a' => 'done', 'b' => 'done'], $this->statuses($state), 'Die neue Frist ist erreicht, der Aufruf geht hinaus.');
        $this->assertSame($day, $state->steps['a']->fresh()?->done_on);
    }

    public function test_reopened_call_is_not_repeated_by_itself(): void
    {
        $state = $this->start([$this->step('a', [...self::CALL, 'offset_days' => -40]), $this->step('b', ['predecessors' => ['a']])]);
        $this->assertSame(1, OperationCall::query()->count());
        $this->intervene($state, fn (Interventions $i, RunState $s) => $i->reopen($s, $s->steps['a'], 'Test', $this->by()));
        app(Engine::class)->tick();
        $this->assertSame(['a' => 'ready', 'b' => 'waiting'], $this->statuses($state));
        $this->assertSame(1, OperationCall::query()->count());
        $this->finish($state, 'a');
        $this->assertSame(2, OperationCall::query()->count(), 'Von Hand geht er nochmals hinaus.');
    }

    public function test_cancelled_run_takes_its_subprocess_along_and_names_executed_calls(): void
    {
        $this->template('kind', [$this->step('k')]);
        $state = $this->start([$this->step('a', [...self::CALL, 'offset_days' => -40]), $this->step('b', ['type' => 'subprocess', 'sub_template' => 'kind'])]);
        $this->intervene($state, fn (Interventions $i, RunState $s) => $i->cancel($s, 'Test', $this->by()));
        $this->assertSame(['cancelled'], Run::query()->distinct()->pluck('status')->all());
        $this->assertSame(['a' => 'done', 'b' => 'cancelled'], $this->statuses($state));
        $this->assertStringContainsString('Schritt a', JournalEntry::query()->where('entry_type', 'compensation')->sole()->text);
    }

    public function test_cancelled_subprocess_fails_the_step_and_a_retry_starts_a_new_one(): void
    {
        $this->template('kind', [$this->step('k')]);
        $state = $this->start([$this->step('a', ['type' => 'subprocess', 'sub_template' => 'kind'])]);
        $child = RunState::load(Run::query()->where('parent_run_id', $state->run->id)->sole());
        $this->intervene($child, fn (Interventions $i, RunState $s) => $i->cancel($s, 'Test', $this->by()));
        $this->assertSame(['a' => 'failed'], $this->statuses($state));

        $this->intervene($state, fn (Interventions $i, RunState $s) => app(Engine::class)->retry($s, $s->steps['a'], $this->by()));
        $this->assertSame(['a' => 'running'], $this->statuses($state));
        $this->assertSame(1, Run::query()->where('parent_run_id', $state->run->id)->where('status', 'running')->count());
    }

    /** Der Übergang ins andere Modul bricht beim ersten Mal ab, danach läuft er wie gewohnt. */
    private function failOnce(): void
    {
        $real = app(OperationGateway::class);
        $failed = false;
        $this->mock(OperationGateway::class)->shouldReceive('call')->andReturnUsing(function (...$arguments) use ($real, &$failed): ?array {
            if (! $failed) {
                $failed = true;
                throw new RuntimeException('Absturz im Test');
            }

            return $real->call(...$arguments);
        });
        app()->forgetScopedInstances();
    }

    /** @param  callable(Interventions, RunState): mixed  $change */
    private function intervene(RunState $state, callable $change): void
    {
        app(Engine::class)->apply(function () use ($state, $change): void {
            $fresh = RunState::load(Run::query()->findOrFail($state->run->id));
            $change(app(Interventions::class), $fresh);
            $fresh->save();
        });
    }

    private function by(): ActingAs
    {
        return new ActingAs('SV', 'Test');
    }
}
