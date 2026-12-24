<?php

namespace App\Console\Commands;

use App\Support\AppVersion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class WriteVersionCommand extends Command
{
    protected $signature = 'flow:version-schreiben';

    protected $description = 'public/version.json schreiben, damit offene Seiten eine neue Version erkennen';

    public function handle(): int
    {
        File::put(public_path('version.json'), json_encode(AppVersion::current(), JSON_THROW_ON_ERROR)."\n");

        return self::SUCCESS;
    }
}
