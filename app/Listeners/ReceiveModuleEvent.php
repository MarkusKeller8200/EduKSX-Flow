<?php

namespace App\Listeners;

use App\Engine\Engine;
use App\Engine\Expression;
use App\Engine\Triggers;
use App\Models\ModuleEvent;
use App\Models\PlannerDate;
use App\Support\Dates;
use App\Templates\Steering;
use EduKSX\Core\Events\PlatformEventReceived;
use Illuminate\Support\Str;

/**
 * Signierte Ereignisse anderer Module (Empfang, Prüfung und Idempotenz: eduksx/core). Termine aus EduKSX-Planner und neue
 * Fassungen aus EduKSX-Codex haben eine feste Form; alle anderen gelten nach dem Register der Modul-Ereignisse.
 */
final class ReceiveModuleEvent
{
    public function __construct(private readonly Engine $engine, private readonly Triggers $triggers, private readonly Steering $steering) {}

    public function handle(PlatformEventReceived $event): void
    {
        match ($event->type) {
            'planner.event.changed' => $this->plannerDate($event->data),
            'codex.act_version.created' => $this->actVersion($event),
            default => $this->moduleEvent($event),
        };
    }

    /** @param  array<string, mixed>  $data */
    private function plannerDate(array $data): void
    {
        $id = Expression::text($data['event_id'] ?? '');
        $day = Expression::text($data['starts_on'] ?? '');
        $series = Expression::text($data['series_key'] ?? '');
        if (! Str::isUuid($id) || $series === '' || ! Dates::isValid($day)) {
            return;
        }
        $this->engine->apply(function () use ($id, $day, $series, $data): void {
            PlannerDate::query()->updateOrCreate(['external_id' => $id], ['series_key' => mb_substr($series, 0, 60), 'title' => mb_substr(Expression::text($data['title'] ?? $series), 0, 200), 'occurs_on' => $day, 'is_cancelled' => (bool) ($data['cancelled'] ?? false)]);
            $this->triggers->plannerDates();
        });
    }

    private function actVersion(PlatformEventReceived $event): void
    {
        $code = Expression::text($event->data['abbreviation'] ?? '');
        if ($code === '') {
            return;
        }
        $validFrom = Expression::text($event->data['valid_from'] ?? '');
        $passages = array_filter(is_array($event->data['changed_passages'] ?? null) ? array_map(Expression::text(...), $event->data['changed_passages']) : []);
        $remark = 'Fassung '.Expression::text($event->data['version'] ?? '').' aus EduKSX-Codex';
        // je geänderter Stelle prüfen (E21); ohne Angabe gilt die ganze Fassung als geändert
        foreach ($passages === [] ? [null] : $passages as $index => $passage) {
            $this->steering->sourceChanged($code, 'new_version', Dates::isValid($validFrom) ? $validFrom : null, $remark, $passage, $index === 0 ? $event->id : null);
        }
    }

    private function moduleEvent(PlatformEventReceived $event): void
    {
        $known = ModuleEvent::query()->where('event_key', $event->type)->first();
        if ($known !== null) {
            $this->engine->apply(fn (): array => $this->triggers->moduleEvent($known, $event->data, $event->id));
        }
    }
}
