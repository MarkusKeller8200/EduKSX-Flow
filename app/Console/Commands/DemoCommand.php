<?php

namespace App\Console\Commands;

use App\Support\DemoData;
use Illuminate\Console\Command;

class DemoCommand extends Command
{
    protected $signature = 'flow:demo';

    protected $description = 'Beispielabläufe mit erfundenen Angaben anlegen (nur ohne bestehende Abläufe und nie in Produktion)';

    public function handle(DemoData $demo): int
    {
        if (app()->isProduction()) {
            $this->error('In Produktion gibt es keine Beispieldaten.');

            return self::FAILURE;
        }
        $count = $demo->install();
        $this->info($count === 0 ? 'Es gibt schon Abläufe, nichts angelegt.' : "{$count} Beispielabläufe angelegt.");

        return self::SUCCESS;
    }
}
