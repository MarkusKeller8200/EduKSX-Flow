<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CountAccountsCommand extends Command
{
    protected $signature = 'flow:konten';

    protected $description = 'Zahl der lokalen Konten ausgeben (für das Script der ersten Einrichtung)';

    public function handle(): int
    {
        $this->line((string) User::query()->count());

        return self::SUCCESS;
    }
}
