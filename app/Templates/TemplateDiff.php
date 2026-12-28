<?php

namespace App\Templates;

use App\Engine\Expression;
use App\Engine\StepType;
use App\Support\Dates;

/** Unterschiede zwischen zwei Fassungen und Drei-Wege-Abgleich mit der Bibliothek (FLW-F-38). */
final class TemplateDiff
{
    /** Verglichene Angaben eines Schritts mit Bezeichnung */
    public const FIELDS = [
        'title' => 'Bezeichnung', 'type' => 'Art', 'role' => 'Verantwortlich', 'offset_days' => 'Frist', 'predecessors' => 'Erst nach', 'operation' => 'Vorgang', 'parameters' => 'Angaben des Aufrufs',
        'automatic' => 'Automatisch', 'condition' => 'Bedingung', 'deadline_type' => 'Fristart', 'source' => 'Quelle', 'informed' => 'Informiert', 'responsibility_number' => 'Funktionendiagramm',
        'options' => 'Möglichkeiten', 'form_fields' => 'Felder des Formulars', 'sub_template' => 'Unterprozess', 'sub_offset_days' => 'Versatz des Unterprozesses', 'approval_roles' => 'Mehrfachgenehmigung', 'approval_quorum' => 'Quorum',
    ];

    /**
     * @param  array<array-key, mixed>  $from  Schritte der einen Fassung
     * @param  array<array-key, mixed>  $to  Schritte der anderen Fassung
     * @return array{added: list<array{code: string, title: string}>, removed: list<array{code: string, title: string}>, changed: list<array{code: string, title: string, fields: list<array{key: string, label: string, from: string, to: string}>}>}
     */
    public static function steps(array $from, array $to): array
    {
        $a = self::byCode($from);
        $b = self::byCode($to);
        $changed = [];
        foreach (array_intersect_key($b, $a) as $code => $step) {
            $fields = [];
            foreach (self::FIELDS as $key => $label) {
                if (self::same($a[$code], $step, $key)) {
                    continue;
                }
                $fields[] = ['key' => $key, 'label' => $label, 'from' => self::display($a[$code], $key), 'to' => self::display($step, $key)];
            }
            if ($fields !== []) {
                $changed[] = [...self::head($step), 'fields' => $fields];
            }
        }

        return ['added' => array_values(array_map(self::head(...), array_diff_key($b, $a))), 'removed' => array_values(array_map(self::head(...), array_diff_key($a, $b))), 'changed' => $changed];
    }

    /** @param  array{added: list<mixed>, removed: list<mixed>, changed: list<mixed>}  $diff */
    public static function isEmpty(array $diff): bool
    {
        return $diff['added'] === [] && $diff['removed'] === [] && $diff['changed'] === [];
    }

    /**
     * Änderungen des Standards gegenüber der übernommenen Basis auf die lokale Fassung anwenden. Was lokal angepasst ist,
     * bleibt und erscheint als Konflikt.
     *
     * @param  array<array-key, mixed>  $base
     * @param  array<array-key, mixed>  $standard
     * @param  array<array-key, mixed>  $local
     * @return array{steps: list<array<string, mixed>>, added: list<array{code: string, title: string}>, removed: list<array{code: string, title: string}>, changed: list<array{code: string, title: string, label: string, from: string, to: string}>, conflicts: list<array{code: string, title: string, text: string}>}
     */
    public static function merge(array $base, array $standard, array $local): array
    {
        $diff = self::steps($base, $standard);
        $b = self::byCode($base);
        $s = self::byCode($standard);
        $result = self::byCode($local);
        $plan = ['added' => [], 'removed' => [], 'changed' => [], 'conflicts' => []];
        foreach ($diff['removed'] as $head) {
            $mine = $result[$head['code']] ?? null;
            if ($mine === null) {
                continue;
            }
            if (array_all(array_keys(self::FIELDS), fn (string $k): bool => self::same($mine, $b[$head['code']], $k))) {
                unset($result[$head['code']]);
                $plan['removed'][] = $head;
            } else {
                $plan['conflicts'][] = [...$head, 'text' => 'Im Standard entfernt, lokal angepasst: bleibt.'];
            }
        }
        foreach ($diff['changed'] as $change) {
            $code = $change['code'];
            if (! isset($result[$code])) {
                continue;   // lokal entfernt: bleibt entfernt
            }
            foreach ($change['fields'] as $field) {
                $key = $field['key'];
                if (self::same($result[$code], $b[$code], $key)) {
                    $result[$code][$key] = $s[$code][$key] ?? null;
                    $plan['changed'][] = ['code' => $code, 'title' => $change['title'], 'label' => $field['label'], 'from' => $field['from'], 'to' => $field['to']];
                } elseif (! self::same($result[$code], $s[$code], $key)) {
                    $plan['conflicts'][] = ['code' => $code, 'title' => $change['title'], 'text' => "{$field['label']}: Standard «".($field['to'] ?: '–').'», lokal «'.(self::display($result[$code], $key) ?: '–').'». Die lokale Anpassung bleibt.'];
                }
            }
        }
        foreach ($diff['added'] as $head) {
            if (! isset($result[$head['code']])) {
                $result[$head['code']] = $s[$head['code']];
                $plan['added'][] = $head;
            }
        }
        foreach ($result as &$step) {   // Verweise auf entfallene Schritte lösen
            $step['predecessors'] = array_values(array_filter($step['predecessors'] ?? [], fn (mixed $p): bool => isset($result[Expression::text($p)])));
        }

        return ['steps' => array_values($result), ...$plan];
    }

    /**
     * @param  array<array-key, mixed>  $steps
     * @return array<string, array<string, mixed>>
     */
    private static function byCode(array $steps): array
    {
        $result = [];
        foreach ($steps as $step) {
            $result[Expression::text($step['code'] ?? '')] = $step;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $step
     * @return array{code: string, title: string}
     */
    private static function head(array $step): array
    {
        return ['code' => Expression::text($step['code'] ?? ''), 'title' => Expression::text($step['title'] ?? '')];
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private static function same(array $a, array $b, string $key): bool
    {
        return self::normalize($a[$key] ?? null) === self::normalize($b[$key] ?? null);
    }

    private static function normalize(mixed $value): string
    {
        if (is_array($value)) {
            if (! array_is_list($value)) {
                ksort($value);
            }

            return $value === [] ? '' : (string) json_encode(array_map(self::normalize(...), $value));
        }

        return is_bool($value) ? ($value ? '1' : '') : ($value === 0 ? '' : Expression::text($value));
    }

    /** @param  array<string, mixed>  $step */
    private static function display(array $step, string $key): string
    {
        $value = $step[$key] ?? null;

        return match ($key) {
            'type' => StepType::tryFrom(Expression::text($value))?->label() ?? '',
            'offset_days' => Dates::offset((int) $value),
            'automatic' => $value ? 'ja' : 'nein',
            'condition' => Expression::describe(is_array($value) ? $value : null),
            'deadline_type' => ['statutory' => 'gesetzlich', 'internal' => 'intern', 'recommendation' => 'Empfehlung'][Expression::text($value)] ?? '',
            'form_fields' => implode(', ', array_map(fn (array $f): string => Expression::text($f['label'] ?? '').(($f['required'] ?? false) ? ' (Pflicht)' : ''), (array) $value)),
            'parameters' => implode(', ', array_map(fn (string|int $k, mixed $v): string => "{$k}: ".Expression::text($v), array_keys((array) $value), (array) $value)),
            default => is_array($value) ? implode(', ', array_map(Expression::text(...), $value)) : Expression::text($value),
        };
    }
}
