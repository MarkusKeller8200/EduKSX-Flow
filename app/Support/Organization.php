<?php

namespace App\Support;

/**
 * Organisation (Mandant) der laufenden Anfrage bzw. des laufenden Auftrags. Betriebsart «eine Schule, eine Instanz»:
 * Ohne ausdrücklich gesetzte Organisation gilt die der Instanz (EDUKSX_ORGANIZATION_ID).
 */
final class Organization
{
    private static ?string $current = null;

    public static function id(): string
    {
        return self::$current ?? strtolower((string) config('flow.organization_id'));
    }

    /**
     * Code im Kontext einer anderen Organisation ausführen; danach gilt wieder die vorherige.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function run(string $id, callable $callback): mixed
    {
        $previous = self::$current;
        self::$current = strtolower($id);
        try {
            return $callback();
        } finally {
            self::$current = $previous;
        }
    }
}
