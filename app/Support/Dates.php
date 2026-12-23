<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

/** Rechnen mit Kalendertagen als «JJJJ-MM-TT», ohne Uhrzeit und damit ohne Sommerzeitfehler. */
final class Dates
{
    public static function parse(string $iso): DateTimeImmutable
    {
        return new DateTimeImmutable($iso.' 12:00:00', new DateTimeZone('UTC'));
    }

    public static function add(string $iso, int $days): string
    {
        return $days === 0 ? $iso : self::parse($iso)->modify(($days > 0 ? '+' : '').$days.' days')->format('Y-m-d');
    }

    /** Monate addieren; gibt es den Tag im Zielmonat nicht, gilt dessen letzter Tag. */
    public static function addMonths(string $iso, int $months): string
    {
        [$y, $m, $d] = array_map(intval(...), explode('-', $iso));
        $index = $y * 12 + $m - 1 + $months;
        $year = intdiv($index, 12);
        $month = $index % 12 + 1;

        return sprintf('%04d-%02d-%02d', $year, $month, min($d, self::daysInMonth($year, $month)));
    }

    public static function daysInMonth(int $year, int $month): int
    {
        return (int) self::parse(sprintf('%04d-%02d-01', $year, $month))->format('t');
    }

    public static function between(string $from, string $to): int
    {
        return (int) self::parse($from)->diff(self::parse($to))->format('%r%a');
    }

    /** Anzeige «23.12.2026» */
    public static function display(?string $iso): string
    {
        return $iso === null || $iso === '' ? '–' : self::parse($iso)->format('d.m.Y');
    }

    /** Abstand zum Stichtag: «T−14», «T», «T+3» */
    public static function offset(int $days): string
    {
        return 'T'.($days === 0 ? '' : ($days > 0 ? '+' : '−').abs($days));
    }

    public static function isValid(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) !== 1) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
