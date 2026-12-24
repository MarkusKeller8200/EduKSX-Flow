<?php

namespace App\Actions;

use App\Engine\ActingAs;
use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\EngineError;
use App\Engine\RunState;
use App\Models\OperationCall;
use App\Models\Run;
use App\Models\RunStep;

/** Rückmeldungen der Module zu Aufrufen. */
final class OperationReplies
{
    public function __construct(private readonly Engine $engine, private readonly Directory $directory) {}

    /** @param  array<string, string>  $values */
    public function succeed(string $callId, array $values): void
    {
        $this->reply($callId, function (RunState $state, RunStep $step, string $module) use ($values): void {
            $this->engine->callback($state, $step, $values, new ActingAs('', "EduKSX-{$module}"));
        });
    }

    public function fail(string $callId, string $message): void
    {
        $this->reply($callId, fn (RunState $state, RunStep $step, string $module) => $this->engine->reject($state, $step, "EduKSX-{$module}: {$message}"));
    }

    /** Nach allen Versuchen nicht zugestellt; ein inzwischen erledigter Schritt bleibt, wie er ist. */
    public function undeliverable(string $callId, string $target): void
    {
        try {
            $this->reply($callId, fn (RunState $state, RunStep $step, string $module) => $this->engine->reject($state, $step, "EduKSX-{$module} hat den Aufruf nicht angenommen."));
        } catch (EngineError) {
            return;
        }
    }

    /** @param  callable(RunState, RunStep, string): void  $change */
    private function reply(string $callId, callable $change): void
    {
        $this->engine->apply(function () use ($callId, $change): void {
            $call = OperationCall::query()->where('event_id', $callId)->where('status', 'accepted')->first() ?? throw new EngineError('Diesen Aufruf gibt es nicht.');
            $state = RunState::load(Run::query()->findOrFail($call->run_id));
            $step = $state->step($call->step_code);
            // nur der letzte Aufruf dieses Schritts zählt: nach «Erneut versuchen» gilt eine späte Antwort auf den alten nicht mehr
            $latest = OperationCall::query()->where('run_id', $call->run_id)->where('step_code', $call->step_code)->where('status', 'accepted')->max('id');
            if ($step === null || $step->status !== 'running' || $latest !== $call->id || ! $state->isActive()) {
                throw new EngineError('Zu diesem Aufruf wird keine Rückmeldung (mehr) erwartet.');
            }
            $operation = $this->directory->operation($call->operation_key);
            $change($state, $step, $operation === null ? '?' : ($this->directory->module($operation->module_id)->name ?? '?'));
            $state->save();
        });
    }
}
