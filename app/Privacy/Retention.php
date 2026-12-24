<?php

namespace App\Privacy;

use App\Access\Accounts;
use App\Models\Notice;
use App\Models\OutgoingEvent;
use App\Models\PlannerDate;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Substitution;
use App\Models\TriggerEvent;
use App\Models\User;
use App\Support\Dates;
use App\Support\FlowSettings;
use App\Support\Organization;
use App\Support\Today;
use EduKSX\Core\Data\DataChanges;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Löschfristen (IDG § 5: nur so lange wie nötig). Abläufe verschwinden mit Schritten, Journal, Aufrufen und Historie. */
final class Retention
{
    public function __construct(private readonly Settings $settings, private readonly Accounts $accounts) {}

    /** @return array<string, int> gelöschte (bzw. in der Vorschau fällige) Einträge */
    public function run(bool $preview = false): array
    {
        // Fristen nach dem echten Tag, nie nach dem Testtag der Simulation
        $today = Carbon::now(Today::ZONE)->toDateString();
        $runsBefore = Dates::add($today, -$this->settings->int(FlowSettings::RETENTION));
        $logsBefore = Dates::add($today, -$this->settings->int(FlowSettings::LOG_RETENTION));
        $runs = Run::query()->where(fn ($q) => $q->where('completed_on', '<', $runsBefore)->orWhere('cancelled_on', '<', $runsBefore));
        $logs = [
            'Mitteilungen' => Notice::query()->where('day', '<', $logsBefore),
            'Auslöseprotokoll' => TriggerEvent::query()->where('day', '<', $logsBefore),
            'Zugestellte Ereignisse' => OutgoingEvent::query()->where('status', '!=', 'pending')->where('created_at', '<', Carbon::now()->subDays(30)),
            'Termine' => PlannerDate::query()->where('occurs_on', '<', $logsBefore),
            'Stellvertretungen' => Substitution::query()->where('valid_until', '<', $logsBefore),
        ];
        $accounts = User::query()->where('disabled_at', '<', Carbon::now()->subDays($this->settings->int(FlowSettings::LOG_RETENTION)));
        $counts = ['Abläufe' => (clone $runs)->count(), 'Gesperrte Konten' => (clone $accounts)->count(), ...array_map(fn ($q): int => (clone $q)->count(), $logs)];
        if ($preview || array_sum($counts) === 0) {
            return $counts;
        }
        DB::transaction(function () use ($runs, $logs, $accounts): void {
            $accounts->get()->each($this->accounts->delete(...));
            $runs->pluck('id')->chunk(200)->each(function ($ids): void {
                $steps = RunStep::query()->whereIn('run_id', $ids)->pluck('id');
                foreach ([['runs', $ids], ['run_steps', $steps]] as [$table, $subjects]) {
                    foreach ($subjects->chunk(500) as $part) {
                        DB::table(DataChanges::table())->where('subject_type', $table)->whereIn('subject_id', $part->all())->delete();
                    }
                }
                Run::query()->whereIn('id', $ids)->toBase()->delete();
            });
            foreach ($logs as $query) {
                $query->toBase()->delete();
            }
        });
        SecurityLog::step('retention.applied', null, 'ok', Organization::id(), $counts);

        return $counts;
    }
}
