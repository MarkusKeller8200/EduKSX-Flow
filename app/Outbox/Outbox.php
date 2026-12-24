<?php

namespace App\Outbox;

use App\Models\OutgoingEvent;
use Illuminate\Support\Str;

/** Legt Ereignisse an andere Module in den Postausgang. Ohne eingetragene Empfänger geschieht nichts. */
final class Outbox
{
    public const TYPES = ['flow.operation.invoked', 'flow.run.completed', 'flow.step.escalated', 'flow.template.review_due'];

    /** @return array<string, string> Modul → Adresse des Empfangs (FLOW_EVENT_TARGETS, «modul=https://…», mit Komma getrennt) */
    public static function targets(): array
    {
        $targets = [];
        foreach (explode(',', (string) config('flow.events.targets')) as $entry) {
            [$module, $url] = array_pad(explode('=', trim($entry), 2), 2, '');
            if ($module !== '' && str_starts_with($url, 'https://')) {
                $targets[$module] = $url;
            }
        }

        return $targets;
    }

    /**
     * @param  array<string, mixed>  $data  nur Kennungen, keine Personendaten
     * @param  string|null  $module  nur an dieses Modul; null = an alle
     */
    public function put(string $type, array $data, ?string $module = null): void
    {
        $id = (string) Str::uuid7();
        foreach (array_keys(self::targets()) as $target) {
            if ($module === null || $module === $target) {
                OutgoingEvent::query()->create(['event_id' => $id, 'target_module' => $target, 'type' => $type, 'payload' => $data, 'status' => 'pending', 'attempts' => 0, 'next_attempt_at' => now()]);
            }
        }
    }
}
