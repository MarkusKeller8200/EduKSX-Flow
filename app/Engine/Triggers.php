<?php

namespace App\Engine;

use App\Models\ModuleEvent;
use App\Models\PlannerDate;
use App\Models\Run;
use App\Support\Dates;
use App\Support\FlowSettings;
use App\Support\Today;
use App\Templates\ReleasedTemplate;
use App\Templates\TemplateCatalog;
use EduKSX\Core\Settings\Settings;

/** Automatische Starts (KONZEPT-FLOW 3.2) durch Ereignisse der Module und Termine aus EduKSX-Planner. */
final class Triggers
{
    /** So lange nach dem Termin wird ein verpasster Start noch nachgeholt (z. B. nach einem Unterbruch). */
    private const CATCH_UP_DAYS = 7;

    public function __construct(private readonly Engine $engine, private readonly TemplateCatalog $catalog, private readonly RunStarter $starter, private readonly Recorder $recorder, private readonly Directory $directory, private readonly Settings $settings) {}

    /**
     * Ereignis eines Moduls: startet alle freigegebenen Vorlagen, die es abonniert haben.
     *
     * @param  array<array-key, mixed>  $data  Angaben des Ereignisses, Schlüssel wie im Register
     * @param  string|null  $eventId  Kennung des Ereignisses; dasselbe Ereignis startet nie zweimal
     * @return list<Run>
     */
    public function moduleEvent(ModuleEvent $event, array $data, ?string $eventId = null): array
    {
        $source = 'EduKSX-'.($this->directory->module($event->module_id)->name ?? '?').': '.$event->title;
        $targets = array_filter($this->catalog->withTrigger('module_event'), fn (array $t): bool => ($t[1]['module_event'] ?? null) === $event->event_key);
        if ($targets === [] || ! $event->is_active) {
            $this->recorder->trigger($source, null, null, 'no_template', 'Keine freigegebene Vorlage hat dieses Ereignis abonniert.');

            return [];
        }
        $runs = [];
        foreach ($targets as [$template, $trigger]) {
            $context = [...$template->defaults(), ...array_intersect_key($event->fixed_values, array_flip($this->keys($template))), ...$this->values($template, $data)];
            $context['stichtag'] = Dates::add(Expression::text($context['stichtag'] ?? '') ?: Today::date(), (int) ($trigger['offset_days'] ?? 0));
            $state = $this->engine->startTriggered($template, $context, $source, $eventId === null ? null : "event|{$template->code}|{$eventId}", ['site_code' => $this->site($data)]);
            if ($state !== null) {
                $runs[] = $state->run;
            }
        }

        return $runs;
    }

    /** Termine aus EduKSX-Planner: Start, sobald der erste Schritt fällig wird (KONZEPT-FLOW E7). */
    public function plannerDates(): void
    {
        if (! $this->settings->bool(FlowSettings::PLANNER_AUTOSTART)) {
            return;
        }
        $today = Today::date();
        foreach ($this->catalog->withTrigger('planner_date') as [$template, $trigger]) {
            $dates = PlannerDate::query()->where('series_key', Expression::text($trigger['series_key'] ?? ''))->where('is_cancelled', false)
                ->whereBetween('occurs_on', [Dates::add($today, -self::CATCH_UP_DAYS), Dates::add($today, $template->leadDays())])->orderBy('occurs_on')->get();
            foreach ($dates as $date) {
                $key = "planner|{$template->code}|{$date->external_id}";
                if ($this->starter->isKnown($key)) {
                    continue;
                }
                $context = [...$template->defaults(), 'person' => $date->title.' '.Dates::display($date->occurs_on), 'stichtag' => $date->occurs_on];
                $this->engine->startTriggered($template, $context, "EduKSX-Planner: «{$date->title}» am ".Dates::display($date->occurs_on), $key, ['planner_date_id' => $date->id]);
            }
        }
    }

    /**
     * Schulhaus des Ereignisses: Kürzel unter «schulhaus»; unbekannt oder inaktiv = ganze Schule.
     *
     * @param  array<array-key, mixed>  $data
     */
    private function site(array $data): ?string
    {
        $code = Expression::text($data['schulhaus'] ?? '');

        return $this->directory->sites()->get($code)?->is_active === true ? $code : null;
    }

    /** @return list<string> */
    private function keys(ReleasedTemplate $template): array
    {
        return array_map(fn (array $f): string => Expression::text($f['key'] ?? ''), $template->fields());
    }

    /**
     * Nur Angaben, die die Vorlage kennt: Flow speichert nichts darüber hinaus (Datenminimierung).
     *
     * @param  array<array-key, mixed>  $data
     * @return array<string, mixed>
     */
    private function values(ReleasedTemplate $template, array $data): array
    {
        $values = [];
        foreach ($template->fields() as $field) {
            $key = Expression::text($field['key'] ?? '');
            $value = Expression::text($data[$key] ?? '');
            if ($value !== '' && (($field['type'] ?? '') !== 'date' || Dates::isValid($value))) {
                $values[$key] = ($field['type'] ?? '') === 'number' && is_numeric($value) ? $value + 0 : mb_substr($value, 0, 200);
            }
        }

        return $values;
    }
}
