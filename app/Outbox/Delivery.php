<?php

namespace App\Outbox;

use App\Actions\OperationReplies;
use App\Models\OutgoingEvent;
use EduKSX\Core\Events\CloudEvent;
use EduKSX\Core\Events\Signer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Stellt den Postausgang zu: signiert, mit Zeitlimit, Wiederholung in wachsenden Abständen und gleichbleibender Kennung, an
 * der Empfänger Wiederholungen erkennen. Ist ein Aufruf endgültig nicht zustellbar, steht der Schritt auf «Fehler».
 */
final class Delivery
{
    /** Minuten bis zum nächsten Versuch; danach gilt das Ereignis als nicht zustellbar */
    public const BACKOFF = [1, 5, 15, 60, 240, 720];

    private const TIMEOUT = 10;

    public function __construct(private readonly OperationReplies $replies) {}

    /** @return int zugestellte Ereignisse */
    public function run(int $limit = 100): int
    {
        $delivered = 0;
        $targets = Outbox::targets();
        foreach (OutgoingEvent::query()->where('status', 'pending')->where('next_attempt_at', '<=', now())->orderBy('id')->limit($limit)->get() as $event) {
            $error = $this->send($event, $targets[$event->target_module] ?? null);
            if ($error === null) {
                $event->update(['status' => 'delivered', 'attempts' => $event->attempts + 1, 'delivered_at' => now(), 'next_attempt_at' => null, 'last_error' => null]);
                $delivered++;

                continue;
            }
            $wait = self::BACKOFF[$event->attempts] ?? null;
            $event->update(['status' => $wait === null ? 'failed' : 'pending', 'attempts' => $event->attempts + 1, 'next_attempt_at' => $wait === null ? null : now()->addMinutes($wait), 'last_error' => $error]);
            if ($wait === null) {
                Log::error('flow.event_undeliverable', ['event_id' => $event->event_id, 'type' => $event->type, 'target' => $event->target_module]);
                if ($event->type === 'flow.operation.invoked') {
                    $this->replies->undeliverable((string) $event->payload['call_id'], $event->target_module);
                }
            }
        }

        return $delivered;
    }

    /** @return string|null Grund des Fehlschlags ohne Inhalte, null = angenommen */
    private function send(OutgoingEvent $event, ?string $url): ?string
    {
        if ($url === null) {
            return 'kein Empfänger eingetragen';
        }
        try {
            $body = CloudEvent::encode(CloudEvent::make((string) config('app.url'), $event->type, $event->payload, null, $event->event_id, $event->created_at));
            $response = Http::timeout(self::TIMEOUT)->connectTimeout(5)->withoutRedirecting()->withHeaders([Signer::HEADER => Signer::header($body, (string) config('flow.events.key'))])
                ->withBody($body, 'application/cloudevents+json')->post($url);

            return $response->successful() ? null : 'HTTP '.$response->status();
        } catch (Throwable $e) {
            return class_basename($e);
        }
    }
}
