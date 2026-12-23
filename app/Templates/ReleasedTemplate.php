<?php

namespace App\Templates;

use App\Engine\Expression;
use App\Support\Dates;
use App\Support\Today;

/** Freigegebene Fassung einer Vorlage, aus der ein Ablauf startet. */
final class ReleasedTemplate
{
    /** @param  array<array-key, mixed>  $content */
    public function __construct(
        public readonly string $id,
        public readonly string $code,
        public readonly string $title,
        public readonly string $group,
        public readonly string $description,
        public readonly int $version,
        public readonly array $content,
    ) {}

    /** @return list<array<string, mixed>> */
    public function fields(): array
    {
        return array_values($this->content['fields'] ?? []);
    }

    /** @return list<array<string, mixed>> */
    public function steps(): array
    {
        return array_values($this->content['steps'] ?? []);
    }

    /** @return list<array<string, mixed>> */
    public function triggers(): array
    {
        return array_values($this->content['triggers'] ?? []);
    }

    /** @return list<string> */
    public function processOwners(): array
    {
        return array_values(array_filter($this->content['process_owners'] ?? [], is_string(...)));
    }

    public function referenceDateLabel(): string
    {
        return Expression::text($this->content['reference_date_label'] ?? 'Stichtag');
    }

    /** Vorlauf in Tagen: so früh vor dem Stichtag beginnt der erste Schritt (KONZEPT-FLOW E7). */
    public function leadDays(): int
    {
        return max([0, ...array_map(fn (array $s): int => -(int) ($s['offset_days'] ?? 0), $this->steps())]);
    }

    /** @return array<string, string|int|float> Vorgabe der Startwerte */
    public function defaults(): array
    {
        $values = [];
        foreach ($this->fields() as $field) {
            $values[Expression::text($field['key'] ?? '')] = match ($field['type'] ?? 'text') {
                'choice' => Expression::text($field['options'][0] ?? ''),
                'date' => Dates::add(Today::date(), 60),
                'number' => 100,
                default => '',
            };
        }

        return $values;
    }
}
