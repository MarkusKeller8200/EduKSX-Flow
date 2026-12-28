<?php

namespace App\Engine;

use App\Models\ResponsibilityTask;
use App\Models\RunStep;
use App\Support\Dates;
use App\Support\Today;

/** Kompetenzen aus dem Funktionendiagramm: Betragsgrenze, Befristung, Vier-Augen-Prinzip, nächste Instanz (KONZEPT-FLOW E14). */
final class Competence
{
    public function __construct(private readonly Directory $directory, private readonly Recorder $recorder) {}

    /** Einmal beim Fälligwerden: Ist die Funktion nicht (mehr) zuständig, geht die Genehmigung an die nächste Instanz. */
    public function check(RunState $state, RunStep $step): void
    {
        $step->competence_checked = true;
        $task = $this->directory->responsibility($step->responsibility_number);
        if ($task === null) {
            return;
        }
        $reason = $this->limit($task, $step->role_code, $state);
        if ($reason === '') {
            return;
        }
        $previous = $step->role_code;
        $next = $this->nextAuthority($task, $previous, $state);
        if ($next === null) {
            $step->authority_change = ['from' => $previous, 'reason' => $reason, 'open' => true];
            $this->recorder->notify(['SV', $previous], $state->run, "«{$step->title}» ({$state->subject()}): {$reason}. Im Funktionendiagramm {$task->number} ist keine weitere Instanz zuständig.");

            return;
        }
        $step->role_code = $next;
        $step->authority_change = ['from' => $previous, 'reason' => $reason, 'open' => false];
        $name = $this->directory->name($next);
        $this->recorder->journal($state->run, 'decision', "«{$step->title}»: {$reason}. Zuständig ist die nächste Instanz {$name} (Funktionendiagramm {$task->number}).");
        $this->recorder->notify([$next, $previous], $state->run, "«{$step->title}» ({$state->subject()}): {$reason}. Genehmigung durch {$name}.");
    }

    public function needsFourEyes(RunStep $step): bool
    {
        return (bool) ($this->features($this->directory->responsibility($step->responsibility_number), $step->role_code)['four_eyes'] ?? false);
    }

    public function mayDelegate(RunStep $step): bool
    {
        return ($this->features($this->directory->responsibility($step->responsibility_number), $step->role_code)['delegable'] ?? null) !== false;
    }

    /** Zweite prüfende Funktion: Prüf- oder Freigabekompetenz im Funktionendiagramm, sonst die vorgesetzte Stelle. */
    public function secondReviewer(RunStep $step): string
    {
        $first = $step->role_code;
        foreach ($this->directory->responsibility($step->responsibility_number)->assignments ?? [] as $code => $assignment) {
            if ($code !== $first && preg_match('/[PFGZ]/', (string) preg_replace('/[()0-9]/', '', Expression::text($assignment['competence'] ?? ''))) === 1) {
                return (string) $code;
            }
        }
        $superior = $this->directory->superior($first);

        return $superior ?? ($first === Directory::MANAGEMENT ? 'SPF' : Directory::MANAGEMENT);
    }

    private function nextAuthority(ResponsibilityTask $task, string $current, RunState $state): ?string
    {
        $level = self::level($this->features($task, $current)['competence'] ?? '');
        $candidates = [];
        foreach ($task->assignments as $code => $assignment) {
            $competence = Expression::text($assignment['competence'] ?? '');
            if ($code !== $current && preg_match('/[EG]/', $competence) === 1 && $this->limit($task, (string) $code, $state) === '') {
                $candidates[(string) $code] = self::level($competence);
            }
        }
        asort($candidates);
        foreach ($candidates as $code => $candidate) {
            if ($candidate > $level) {
                return $code;
            }
        }

        return array_key_first($candidates);
    }

    /** Grund, weshalb die Kompetenz hier nicht gilt; leer = sie gilt. */
    private function limit(ResponsibilityTask $task, string $code, RunState $state): string
    {
        $features = $this->features($task, $code);
        $limit = (float) ($features['amount_limit'] ?? 0);
        $amount = (float) Expression::text($state->run->context['betrag'] ?? 0);
        if ($limit > 0 && $amount > $limit) {
            return 'Betrag CHF '.self::money($amount).' über der Grenze von CHF '.self::money($limit);
        }
        $until = Expression::text($features['valid_until'] ?? '');

        return $until !== '' && Today::date() > $until ? 'Kompetenz befristet bis '.Dates::display($until) : '';
    }

    /** @return array<string, mixed> */
    private function features(?ResponsibilityTask $task, string $code): array
    {
        $assignment = $task->assignments[$code] ?? [];

        return is_array($assignment) ? $assignment : [];
    }

    /** Instanz des Entscheids: «E2» = 2, ohne Zahl 1. */
    public static function level(mixed $competence): int
    {
        return preg_match('/[EG](\d)/', Expression::text($competence), $m) === 1 ? (int) $m[1] : 1;
    }

    private static function money(float $amount): string
    {
        return number_format($amount, 0, '.', '’');
    }
}
