<?php

namespace App\Console\Commands;

use App\Support\BaseData;
use Illuminate\Console\Command;

class BaseDataCommand extends Command
{
    protected $signature = 'flow:grundbestand';

    protected $description = 'Funktionen, Kataloge, Rechtsgrundlagen und Ablaufvorlagen anlegen, soweit sie fehlen (ändert nichts Bestehendes)';

    public function handle(BaseData $data): int
    {
        foreach ($data->install() as $label => $count) {
            $this->line("{$label}: {$count} neu");
        }

        return self::SUCCESS;
    }
}
