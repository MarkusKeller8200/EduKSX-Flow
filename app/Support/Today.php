<?php

namespace App\Support;

use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Carbon;

/**
 * «Heute» für Fristen und Termine, in der Zeitzone der Schule. Mit eingeschalteter Simulation (nie in Produktion) lässt
 * sich ein Testtag festlegen, um Fristen und automatische Starts durchzuspielen.
 */
final class Today
{
    public const SETTING = 'simulation.today';

    public const ZONE = 'Europe/Zurich';

    public static function date(): string
    {
        if (self::simulationEnabled()) {
            $day = app(Settings::class)->string(self::SETTING);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) === 1) {
                return $day;
            }
        }

        return Carbon::now(self::ZONE)->toDateString();
    }

    public static function simulationEnabled(): bool
    {
        return (bool) config('flow.simulation') && ! app()->isProduction();
    }

    public static function isSimulated(): bool
    {
        return self::date() !== Carbon::now(self::ZONE)->toDateString();
    }
}
