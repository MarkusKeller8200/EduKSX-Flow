<?php

namespace App\Presentation;

use App\Access\ActiveFunction;
use App\Access\Permissions;
use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\RunState;
use App\Engine\StepType;
use App\Models\Run;
use App\Models\RunStep;
use App\Support\Dates;
use App\Support\Today;

/** Liest Abläufe nur so weit, wie die aktive Funktion sie sehen darf (Datenminimierung, NF-06). */
final class RunQuery
{
    /** @var list<RunState>|null */
    private ?array $active = null;

    public function __construct(private readonly Permissions $permissions, private readonly ActiveFunction $function, private readonly Directory $directory, private readonly Engine $engine) {}

    /** @return list<RunState> laufende und pausierte Abläufe, die die Funktion sieht */
    public function active(): array
    {
        return $this->active ??= $this->visible(RunState::loadMany(Run::query()->whereIn('status', ['running', 'paused'])->orderBy('reference_on')->get()));
    }

    /** @return list<RunState> beendete Abläufe, neuste zuerst */
    public function ended(int $limit = 100): array
    {
        return $this->visible(RunState::loadMany(Run::query()->whereIn('status', ['completed', 'cancelled'])->orderByDesc('number')->limit($limit)->get()));
    }

    /** Ein Ablauf, den die Funktion sehen darf; sonst 404 (auch wenn es ihn gibt). */
    public function find(string $id): RunState
    {
        $state = RunState::load(Run::query()->findOrFail($id));
        abort_unless($this->permissions->seesRun($state->run, $state->steps), 404);

        return $state;
    }

    /** @return list<array{0: RunState, 1: RunStep}> offene Aufgaben der aktiven Funktion, auch in Vertretung, nach Frist */
    public function myTasks(): array
    {
        return $this->tasks(fn (RunState $state, RunStep $step): bool => $this->isMine($step));
    }

    /**
     * @param  (callable(RunState, RunStep): bool)|null  $filter
     * @return list<array{0: RunState, 1: RunStep}>
     */
    public function tasks(?callable $filter = null): array
    {
        return $this->steps(fn (RunState $state, RunStep $step): bool => $state->run->status === 'running' && in_array($step->status, ['ready', 'running', 'failed'], true)
            && ! ($step->status === 'running' && $step->step_type === StepType::Subprocess->value) && ($filter === null || $filter($state, $step)));
    }

    /** @return list<array{0: RunState, 1: RunStep}> wartende und geplante Schritte der Funktion in den nächsten Tagen */
    public function upcoming(int $days): array
    {
        $until = Dates::add(Today::date(), $days);
        $code = $this->function->code();

        return $this->steps(fn (RunState $state, RunStep $step): bool => $state->run->status === 'running' && $step->role_code === $code && in_array($step->status, ['waiting', 'scheduled'], true) && $state->dueOn($step) <= $until);
    }

    /**
     * @param  callable(RunState, RunStep): bool  $filter
     * @return list<array{0: RunState, 1: RunStep}>
     */
    public function steps(callable $filter): array
    {
        $found = [];
        foreach ($this->active() as $state) {
            foreach ($state->steps as $step) {
                if ($filter($state, $step)) {
                    $found[] = [$state, $step];
                }
            }
        }
        usort($found, fn (array $a, array $b): int => $a[0]->dueOn($a[1]) <=> $b[0]->dueOn($b[1]));

        return $found;
    }

    public function isMine(RunStep $step): bool
    {
        $code = $this->function->code();

        return $code !== null && array_any($this->engine->actors($step), fn (string $a): bool => $a === $code || $this->directory->substitutes($code, $a));
    }

    /**
     * @param  list<RunState>  $states
     * @return list<RunState>
     */
    private function visible(array $states): array
    {
        return array_values(array_filter($states, fn (RunState $s): bool => $this->permissions->seesRun($s->run, $s->steps)));
    }
}
