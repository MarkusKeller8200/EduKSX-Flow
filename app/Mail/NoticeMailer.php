<?php

namespace App\Mail;

use App\Models\FlowFunction;
use App\Models\Notice;
use App\Support\FlowSettings;
use EduKSX\Core\Mail\MailConnections;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Sendet je Funktionspostfach höchstens eine Sammelmail pro Lauf über Mitteilungen seit der letzten. */
final class NoticeMailer
{
    /** Ältere Mitteilungen lösen keine E-Mail mehr aus, z. B. nach dem Einschalten oder einem langen Ausfall. */
    private const WINDOW_DAYS = 7;

    public function __construct(private readonly Settings $settings) {}

    public function isReady(): bool
    {
        return $this->settings->bool(FlowSettings::NOTICE_MAIL) && MailConnections::configured();
    }

    /** @return array{sent: int, failed: int} */
    public function run(): array
    {
        $result = ['sent' => 0, 'failed' => 0];
        if (! $this->isReady()) {
            return $result;
        }
        foreach (FlowFunction::query()->where('is_active', true)->where('is_external', false)->whereNotNull('mailbox')->get() as $function) {
            $new = Notice::query()->where('function_code', $function->code)->where('id', '>', $function->mailed_notice_id ?? 0)->where('occurred_at', '>=', Carbon::now()->subDays(self::WINDOW_DAYS));
            $last = (clone $new)->max('id');
            if ($last === null) {
                continue;
            }
            try {
                Mail::to((string) $function->mailbox)->send(new NewNotices($function->name, $new->where('id', '<=', $last)->count()));
            } catch (Throwable $e) {
                // Meldungen des Mailservers können Adressen enthalten: nur die Art festhalten, der nächste Lauf versucht es erneut
                Log::warning('Hinweis an ein Funktionspostfach nicht gesendet.', ['function' => $function->code, 'error' => $e::class]);
                $result['failed']++;

                continue;
            }
            // Zähler des Versands, keine Änderung an der Funktion: ohne Historie und Bearbeitungsstand
            FlowFunction::query()->whereKey($function->id)->toBase()->update(['mailed_notice_id' => $last]);
            $result['sent']++;
        }

        return $result;
    }
}
