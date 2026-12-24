<?php

namespace App\Engine;

use App\Support\Dates;

/**
 * Platzhalter und Bedingungen eines Ablaufs. Platzhalter: {person} (Startfeld), {stichtag}, {stichtag-14} und
 * {o5.username} (Ergebnis eines früheren Schritts). Es wird nur ersetzt und verglichen, nie Code ausgewertet.
 */
final class Expression
{
    public const REFERENCE_DATE = '/^stichtag\s*([+-]\s*\d+)?$/';

    public const OPERATORS = ['=', '!=', '<', '>', 'in'];

    /**
     * @param  array<array-key, mixed>  $context  Startwerte
     * @param  array<string, array<array-key, mixed>|null>  $results  Ergebnis je Schrittkürzel
     */
    public function __construct(private readonly array $context, private readonly string $referenceOn, private readonly array $results) {}

    /** @return array{0: string, 1: list<string>} Text und fehlende Platzhalter */
    public function resolve(mixed $text, bool $rawDates = false): array
    {
        $missing = [];
        $resolved = (string) preg_replace_callback('/\{([^}]+)\}/', function (array $m) use ($rawDates, &$missing): string {
            $key = trim($m[1]);
            $value = $this->value($key);
            if ($value === null || $value === '') {
                $missing[] = $key;

                return $m[0];
            }

            return ! $rawDates && Dates::isValid($value) ? Dates::display($value) : $value;
        }, self::text($text));

        return [$resolved, $missing];
    }

    /** Wert eines Platzhalters ohne Klammern; null = nicht vorhanden. */
    public function value(string $key): ?string
    {
        if (preg_match(self::REFERENCE_DATE, $key, $m) === 1) {
            return Dates::add($this->referenceOn, isset($m[1]) ? (int) str_replace(' ', '', $m[1]) : 0);
        }
        if (str_contains($key, '.')) {
            [$step, $field] = explode('.', $key, 2);
            $value = $this->results[$step][$field] ?? null;
        } else {
            $value = $this->context[$key] ?? null;
        }

        return $value === null ? null : self::text($value);
    }

    /** @param  array<array-key, mixed>|null  $condition */
    public static function refersToStep(?array $condition): bool
    {
        return str_contains(self::text($condition['field'] ?? ''), '.');
    }

    /** @param  array<array-key, mixed>|null  $condition */
    public function matches(?array $condition): bool
    {
        $field = self::text($condition['field'] ?? '');
        if ($field === '') {
            return true;
        }
        $actual = $this->value($field);
        if ($actual === null && str_contains($field, '.')) {
            return false;
        }
        $actual ??= '';
        [$expected] = $this->resolve($condition['value'] ?? '', true);

        return match ($condition['op'] ?? null) {
            '=' => $actual === $expected,
            '!=' => $actual !== $expected,
            '<' => is_numeric(self::number($actual)) && is_numeric(self::number($expected)) && (float) self::number($actual) < (float) self::number($expected),
            '>' => is_numeric(self::number($actual)) && is_numeric(self::number($expected)) && (float) self::number($actual) > (float) self::number($expected),
            'in' => in_array($actual, array_map(trim(...), explode(',', $expected)), true),
            default => true,
        };
    }

    /**
     * Lesbare Bedingung; ein Verweis auf ein Ergebnis nennt den Schritt.
     *
     * @param  array<array-key, mixed>|null  $condition
     * @param  array<string, string>  $titles  Titel je Schrittkürzel
     * @param  array<string, string>  $labels  Bezeichnung je Startangabe
     */
    public static function describe(?array $condition, array $titles = [], array $labels = []): string
    {
        $field = self::text($condition['field'] ?? '');
        if ($field === '') {
            return '';
        }
        $value = self::text($condition['value'] ?? '');
        if (str_contains($field, '.')) {
            [$step, $key] = explode('.', $field, 2);
            $label = ['decision' => 'Entscheid', 'choice' => 'Wahl'][$key] ?? $key;
            $field = isset($titles[$step]) ? "{$label} «{$titles[$step]}»" : $field;
            $value = ['approved' => 'genehmigt', 'rejected' => 'abgelehnt'][$value] ?? $value;
        }
        $field = $labels[$field] ?? $field;
        $op = ['=' => 'ist', 'in' => 'ist eines von', '!=' => 'ist nicht', '<' => 'kleiner als', '>' => 'grösser als'][self::text($condition['op'] ?? '=')] ?? self::text($condition['op'] ?? '=');

        return "{$field} {$op} {$value}";
    }

    public static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private static function number(string $value): string
    {
        return str_replace([',', '’', "'"], ['.', '', ''], trim($value));
    }
}
