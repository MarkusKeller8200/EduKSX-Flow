<?php

namespace App\Console\Commands;

use App\Engine\Engine;
use App\Engine\Triggers;
use Illuminate\Console\Command;

class EngineCommand extends Command
{
    protected $signature = 'flow:motor';

    protected $description = 'Termine und Fristen prüfen, fällige Schritte ausführen, eskalieren und Abläufe starten (alle 15 Minuten, wiederholbar)';

    public function handle(Engine $engine, Triggers $triggers): int
    {
        $engine->apply(fn (): null => $triggers->plannerDates());

        return self::SUCCESS;
    }
}
