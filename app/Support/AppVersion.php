<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/** Laufende Version aus der Datei VERSION, Stufe und Build aus der Umgebung (EduKSX-Core docs/GITHUB-ABLAUF.md). */
final class AppVersion
{
    public const STAGES = ['dev', 'beta', 'rc', 'stabil'];

    /** @return array{version: string, stage: string, build: string|null} */
    public static function current(): array
    {
        $version = self::release();
        $stage = strtolower(trim((string) config('flow.footer.stage')));
        $stage = in_array($stage, self::STAGES, true) ? $stage : 'dev';
        if ($stage !== 'dev' && str_contains($version, '-')) {
            // eine Vorabversion erscheint nie als stabil
            $stage = preg_match('/-(beta|rc)\b/', $version, $m) === 1 ? $m[1] : 'dev';
        }
        $build = strtolower(trim((string) config('flow.footer.build')));

        return ['version' => $version, 'stage' => $stage, 'build' => preg_match('/^[0-9a-f]{7,40}$/', $build) === 1 ? $build : null];
    }

    public static function release(): string
    {
        return trim((string) File::get(base_path('VERSION')));
    }

    /** Stand des Quellcodes auf GitHub: Commit des Images, sonst Tag der Version, für Entwicklungsstände main. */
    public static function ref(): string
    {
        $version = self::release();

        return self::current()['build'] ?? (str_contains($version, '-dev') ? 'main' : 'v'.$version);
    }
}
