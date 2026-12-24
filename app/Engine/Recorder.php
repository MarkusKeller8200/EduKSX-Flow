<?php

namespace App\Engine;

use App\Models\JournalEntry;
use App\Models\Notice;
use App\Models\OperationCall;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\TriggerEvent;
use App\Support\Today;

/** Schreibt Journal, Mitteilungen, Aufrufprotokoll und Auslöseprotokoll (alle nur anhängend). */
final class Recorder
{
    public function __construct(private readonly Directory $directory) {}

    public function journal(Run $run, string $type, string $text, ?string $reason = null, ?ActingAs $by = null): void
    {
        JournalEntry::query()->create(['run_id' => $run->id, 'day' => Today::date(), 'actor_label' => ($by ?? ActingAs::flow())->label, 'entry_type' => $type, 'text' => $text, 'reason' => $reason === '' ? null : $reason]);
    }

    /**
     * Mitteilung an Funktionen; heute geltende Stellvertretungen erhalten sie ebenfalls.
     *
     * @param  iterable<string|null>  $functions
     */
    public function notify(iterable $functions, ?Run $run, string $text): void
    {
        foreach (array_unique(array_filter([...$functions])) as $code) {
            $this->notice($code, $run, $text);
            foreach ($this->directory->substitutesOf($code) as $substitute) {
                $this->notice($substitute, $run, 'In Vertretung für '.$this->directory->name($code).': '.$text);
            }
        }
    }

    /** @param  array<string, mixed>|null  $response */
    public function call(Run $run, RunStep $step, string $status, ?array $response): OperationCall
    {
        return OperationCall::query()->create(['run_id' => $run->id, 'step_code' => $step->code, 'title' => $step->title, 'operation_key' => (string) $step->operation_key, 'parameters' => $step->parameters ?? [], 'status' => $status, 'response' => $response, 'day' => Today::date()]);
    }

    public function trigger(string $source, ?string $templateCode, ?Run $run, string $outcome, string $text): void
    {
        TriggerEvent::query()->create(['source' => $source, 'template_code' => $templateCode, 'run_id' => $run?->id, 'outcome' => $outcome, 'text' => $text, 'day' => Today::date()]);
    }

    private function notice(string $code, ?Run $run, string $text): void
    {
        Notice::query()->create(['function_code' => $code, 'run_id' => $run?->id, 'day' => Today::date(), 'text' => $text]);
    }
}
