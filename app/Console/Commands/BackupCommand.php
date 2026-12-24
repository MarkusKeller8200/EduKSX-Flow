<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class BackupCommand extends Command
{
    protected $signature = 'flow:sichern';

    protected $description = 'Kopie der SQLite-Datenbank in storage/app/backups anlegen (täglich, die letzten zehn bleiben)';

    public function handle(): int
    {
        if (config('database.default') !== 'sqlite') {
            $this->line('PostgreSQL sichert der Betrieb mit pg_dump (docs/BETRIEB.md).');

            return self::SUCCESS;
        }
        $result = Process::timeout(600)->run([PHP_BINARY, base_path('docker/sicherung.php'), (string) config('database.connections.sqlite.database'), storage_path('app/backups'), 'taeglich']);
        $this->line(trim($result->output().$result->errorOutput()));

        return $result->successful() ? self::SUCCESS : self::FAILURE;
    }
}
