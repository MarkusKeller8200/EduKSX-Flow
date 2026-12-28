<?php

namespace App\Templates;

use App\Models\Run;
use App\Models\RunStep;
use App\Support\Dates;
use App\Support\Today;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kennzahlen je Vorlage (KONZEPT-FLOW 3.9): Sie zeigen, ob Fristen und Umfang einer Vorlage passen, nie die Arbeit von Personen.
 * Darum keine Werte je Schritt, Schulhaus oder Funktion, nur zwei feste Zeiträume und unter der Mindestzahl gar keine Werte.
 * Gerechnet wird beim Aufruf; gespeichert wird nichts.
 *
 * @phpstan-type Figures array{completed: int, cancelled: int, median_days: int, on_time_percent: int}
 */
final class Statistics
{
    public const MINIMUM = 5;

    public const RECENT = '12-monate';

    public const LAST_YEAR = 'vorjahr';

    /** @return array{key: string, from: string, to: string} Zeitraum; Unbekanntes gilt als «letzte 12 Monate» */
    public static function period(mixed $input): array
    {
        $today = Today::date();
        if ($input === self::LAST_YEAR) {
            $year = (int) substr($today, 0, 4) - 1;

            return ['key' => self::LAST_YEAR, 'from' => "{$year}-01-01", 'to' => "{$year}-12-31"];
        }

        return ['key' => self::RECENT, 'from' => Dates::add(Dates::addMonths($today, -12), 1), 'to' => $today];
    }

    /**
     * Vorlagen mit zu wenigen abgeschlossenen Abläufen fehlen im Ergebnis.
     *
     * @param  array{key: string, from: string, to: string}  $period
     * @return array<string, Figures> Kennung der Vorlage → Werte
     */
    public function figures(array $period, ?string $templateId = null): array
    {
        $ended = fn (string $status, string $column): Builder => Run::query()->where('status', $status)->whereBetween($column, [$period['from'], $period['to']])
            ->when($templateId !== null, fn (Builder $q) => $q->where('template_id', $templateId));
        $completed = $ended('completed', 'completed_on');
        $cancelled = $ended('cancelled', 'cancelled_on')->toBase()->selectRaw('template_id, count(*) as total')->groupBy('template_id')->pluck('total', 'template_id');
        $latest = $this->latestCompletions($completed->clone()->select('id'));

        $figures = [];
        foreach ($completed->get(['id', 'template_id', 'reference_on', 'started_on', 'completed_on'])->groupBy('template_id') as $template => $runs) {
            if ($runs->count() < self::MINIMUM) {
                continue;
            }
            $onTime = $runs->filter(fn (Run $run): bool => ! array_any($latest[$run->id] ?? [], fn (string $done, int $offset): bool => $done > Dates::add($run->reference_on, $offset)));
            $figures[(string) $template] = [
                'completed' => $runs->count(),
                'cancelled' => (int) ($cancelled[$template] ?? 0),
                'median_days' => (int) round((float) $runs->map(fn (Run $run): int => Dates::between($run->started_on, (string) $run->completed_on))->median()),
                'on_time_percent' => (int) round($onTime->count() / $runs->count() * 100),
            ];
        }

        return $figures;
    }

    /**
     * Übersprungene Schritte zählen nicht: Sie wurden nicht erledigt.
     *
     * @param  Builder<Run>  $runs
     * @return array<string, array<int, string>> Ablauf → Abstand zum Stichtag → spätester Tag der Erledigung
     */
    private function latestCompletions(Builder $runs): array
    {
        $latest = [];
        $rows = RunStep::query()->whereIn('run_id', $runs)->where('status', 'done')->whereNotNull('done_on')->toBase()
            ->selectRaw('run_id, offset_days, max(done_on) as done_on')->groupBy('run_id', 'offset_days')->get();
        foreach ($rows as $row) {
            $latest[(string) $row->run_id][(int) $row->offset_days] = (string) $row->done_on;
        }

        return $latest;
    }
}
