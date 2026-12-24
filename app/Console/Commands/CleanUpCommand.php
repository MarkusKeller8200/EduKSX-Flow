<?php

namespace App\Console\Commands;

use App\Privacy\Retention;
use Illuminate\Console\Command;

class CleanUpCommand extends Command
{
    protected $signature = 'flow:aufraeumen {--vorschau : Nur zählen, nichts löschen}';

    protected $description = 'Abgeschlossene Abläufe, Mitteilungen und Protokolle nach Ablauf der Aufbewahrung löschen (täglich)';

    public function handle(Retention $retention): int
    {
        foreach ($retention->run((bool) $this->option('vorschau')) as $label => $count) {
            $this->line("{$label}: {$count}");
        }

        return self::SUCCESS;
    }
}
