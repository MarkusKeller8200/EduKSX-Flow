<?php

namespace App\Engine;

use App\Models\ResponsibilityTask;
use App\Support\Today;

/** Auffälligkeiten im Funktionendiagramm (KONZEPT-FLOW E18): Hinweise zum Prüfen, sie sperren nichts. */
final class ResponsibilityChecker
{
    private const DECIDES = '/[EG]/';

    /** Kompetenzen, die nicht alle bei derselben Funktion liegen sollen */
    private const DUTIES = ['entscheidet' => '/[EGFZ]/', 'führt aus' => '/[VAT]/', 'kontrolliert' => '/[CP]/'];

    public function __construct(private readonly Directory $directory) {}

    /** @return list<array{kind: string, text: string}> */
    public function check(ResponsibilityTask $task): array
    {
        $valid = $this->valid($task);
        $deciding = array_filter($valid, fn (array $a): bool => preg_match(self::DECIDES, Expression::text($a['competence'])) === 1);
        $findings = [];
        if ($deciding === []) {
            $findings[] = ['kind' => 'decision', 'text' => 'Niemand entscheidet.'];
        } elseif (array_all($deciding, fn (array $a): bool => (float) Expression::text($a['amount_limit'] ?? 0) > 0)) {
            $findings[] = ['kind' => 'decision', 'text' => 'Über der höchsten Betragsgrenze entscheidet niemand.'];
        }
        if (! array_any($valid, fn (array $a): bool => preg_match(self::DUTIES['führt aus'], Expression::text($a['competence'])) === 1)) {
            $findings[] = ['kind' => 'execution', 'text' => 'Niemand bereitet vor oder führt aus.'];
        }

        return [...$findings, ...$this->conflicts($deciding), ...$this->separation($valid)];
    }

    /**
     * Zuweisungen, die heute gelten: Funktion aktiv, Befristung nicht abgelaufen.
     *
     * @return array<string, array<string, mixed>>
     */
    private function valid(ResponsibilityTask $task): array
    {
        $functions = $this->directory->functions();
        $valid = [];
        foreach ($task->assignments as $code => $assignment) {
            $until = Expression::text($assignment['valid_until'] ?? '');
            if (($functions->get($code)->is_active ?? false) && ($until === '' || $until >= Today::date())) {
                $valid[(string) $code] = [...$assignment, 'competence' => Expression::text($assignment['competence'] ?? '')];
            }
        }

        return $valid;
    }

    /**
     * Gleiche Instanz bei mehreren Funktionen, ohne dass etwas die Entscheide abgrenzt.
     *
     * @param  array<string, array<string, mixed>>  $deciding
     * @return list<array{kind: string, text: string}>
     */
    private function conflicts(array $deciding): array
    {
        $levels = [];
        foreach ($deciding as $code => $assignment) {
            $competence = Expression::text($assignment['competence']);
            // Klammern heissen «bedingt»: der Entscheid gilt nur in bestimmten Fällen
            $limited = str_starts_with($competence, '(') || array_any(['amount_limit', 'condition', 'scope', 'collective'], fn (string $key): bool => (bool) ($assignment[$key] ?? false));
            if (! $limited) {
                $levels[Competence::level($competence)][] = $this->directory->name($code);
            }
        }
        $findings = [];
        foreach ($levels as $names) {
            if (count($names) > 1) {
                $findings[] = ['kind' => 'conflict', 'text' => implode(' und ', $names).' entscheiden gleichzeitig, ohne Abgrenzung.'];
            }
        }

        return $findings;
    }

    /**
     * Eine Funktion vereint mehrere Pflichten, und keine andere entscheidet oder kontrolliert mit.
     *
     * @param  array<string, array<string, mixed>>  $valid
     * @return list<array{kind: string, text: string}>
     */
    private function separation(array $valid): array
    {
        $findings = [];
        foreach ($valid as $code => $assignment) {
            $duties = array_keys(array_filter(self::DUTIES, fn (string $pattern): bool => preg_match($pattern, Expression::text($assignment['competence'])) === 1));
            $others = array_diff_key($valid, [$code => true]);
            $controlled = array_any($others, fn (array $a): bool => preg_match('/[EGFZCP]/', Expression::text($a['competence'])) === 1);
            if (count($duties) > 1 && ! $controlled && ! ($assignment['four_eyes'] ?? false)) {
                $last = array_pop($duties);
                $findings[] = ['kind' => 'separation', 'text' => $this->directory->name($code).' '.implode(', ', $duties)." und {$last}, ohne dass jemand anderes kontrolliert."];
            }
        }

        return $findings;
    }
}
