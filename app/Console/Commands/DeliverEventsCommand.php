<?php

namespace App\Console\Commands;

use App\Outbox\Delivery;
use Illuminate\Console\Command;

class DeliverEventsCommand extends Command
{
    protected $signature = 'flow:ereignisse-zustellen';

    protected $description = 'Ereignisse und Aufrufe an andere Module zustellen (jede Minute)';

    public function handle(Delivery $delivery): int
    {
        $count = $delivery->run();
        if ($count > 0) {
            $this->line("Zugestellt: {$count}");
        }

        return self::SUCCESS;
    }
}
