<?php

namespace App\Privacy;

use App\Engine\Expression;
use App\Engine\RunState;
use App\Models\JournalEntry;
use App\Models\Notice;
use App\Models\OperationCall;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Auth\Passkeys;

/**
 * Angaben zu einer Person für Auskunft und Herausgabe. Flow führt keine Personen: Gesucht wird der Name in Startwerten und
 * Ergebnissen der Abläufe. Wer die Auskunft gibt, prüft Treffer gleichen Namens und Rechte Dritter.
 */
final class PersonExport
{
    /** @return array{name: string, created_at: string, runs: list<array<string, mixed>>, accounts: list<array<string, mixed>>} */
    public function for(string $name): array
    {
        $runs = [];
        foreach (RunState::loadMany(Run::query()->orderBy('number')->get()) as $state) {
            if ($this->mentions($state, $name)) {
                $runs[] = $this->run($state);
            }
        }

        return [
            'name' => $name, 'created_at' => now()->toIso8601String(), 'runs' => $runs,
            'accounts' => array_values(User::query()->where('organization_id', Organization::id())->get()->filter(fn (User $u): bool => $this->contains($u->name, $name))->map(fn (User $u): array => ['name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'functions' => $u->functions, 'sites' => $u->sites, 'last_login_on' => $u->last_login_on, 'passkeys' => Passkeys::count($u->id)])->all()),
        ];
    }

    private function mentions(RunState $state, string $name): bool
    {
        $texts = array_map(Expression::text(...), array_values($state->run->context));
        foreach ($state->steps as $step) {
            array_push($texts, $step->remark ?? '', $step->done_by ?? '', ...array_map(Expression::text(...), array_values($step->result ?? [])));
        }

        return array_any($texts, fn (string $text): bool => $this->contains($text, $name));
    }

    private function contains(string $text, string $name): bool
    {
        return mb_stripos($text, trim($name)) !== false;
    }

    /** @return array<string, mixed> */
    private function run(RunState $state): array
    {
        $id = $state->run->id;

        return [
            ...$state->run->only(['number', 'title', 'reference_date_label', 'reference_on', 'site_code', 'status', 'started_on', 'completed_on', 'cancelled_on', 'cancel_reason', 'context']),
            'steps' => array_values($state->steps->map(fn (RunStep $s): array => $s->only(['title', 'role_code', 'status', 'parameters', 'result', 'remark', 'done_on', 'done_by']))->all()),
            'journal' => JournalEntry::query()->where('run_id', $id)->orderBy('id')->get(['day', 'actor_label', 'text', 'reason'])->toArray(),
            'calls' => OperationCall::query()->where('run_id', $id)->orderBy('id')->get(['day', 'title', 'operation_key', 'parameters', 'status', 'response'])->toArray(),
            'notices' => Notice::query()->where('run_id', $id)->orderBy('id')->get(['day', 'function_code', 'text'])->toArray(),
        ];
    }
}
