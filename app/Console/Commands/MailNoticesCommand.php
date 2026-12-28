<?php

namespace App\Console\Commands;

use App\Mail\NoticeMailer;
use Illuminate\Console\Command;

class MailNoticesCommand extends Command
{
    protected $signature = 'flow:hinweise-senden';

    protected $description = 'Funktionspostfächer auf neue Mitteilungen hinweisen, ohne Namen (werktags um 07:00, sofern eingeschaltet)';

    public function handle(NoticeMailer $mailer): int
    {
        if (! $mailer->isReady()) {
            $this->line('Ausgeschaltet oder kein Mailserver eingetragen (docs/BETRIEB.md).');

            return self::SUCCESS;
        }
        $result = $mailer->run();
        $this->line("Gesendet: {$result['sent']}, fehlgeschlagen: {$result['failed']}");

        return $result['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
