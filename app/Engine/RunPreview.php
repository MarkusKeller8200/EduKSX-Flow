<?php

namespace App\Engine;

use App\Support\Dates;
use App\Support\Today;
use App\Templates\ReleasedTemplate;

/** Vorschau vor dem Start (FLW-F-09): Fristen, entfallende Schritte und was sich erst im Ablauf entscheidet. */
final class RunPreview
{
    public function __construct(private readonly RunStarter $starter) {}

    /**
     * @param  array<string, mixed>  $context
     * @return array{steps: list<array<string, mixed>>, late: bool, duplicate: array{id: string, number: string}|null}
     */
    public function build(ReleasedTemplate $template, array $context): array
    {
        $reference = Expression::text($context['stichtag'] ?? '');
        $valid = Dates::isValid($reference);
        $expression = new Expression($context, $valid ? $reference : Today::date(), []);
        $depends = [];
        $steps = [];
        foreach ($template->steps() as $step) {
            $code = Expression::text($step['code']);
            $condition = $step['condition'] ?? null;
            $predecessors = array_map(Expression::text(...), $step['predecessors'] ?? []);
            $depends[$code] = Expression::refersToStep($condition) || ($predecessors !== [] && array_all($predecessors, fn (string $p): bool => $depends[$p] ?? false));
            $plan = $depends[$code] ? 'decided_later' : ($expression->matches($condition) ? 'planned' : 'dropped');
            $due = $valid ? Dates::add($reference, (int) $step['offset_days']) : null;
            $steps[] = [
                'code' => $code, 'title' => $step['title'], 'type' => $step['type'], 'role' => $step['role'], 'due_on' => $due, 'deadline_type' => $step['deadline_type'] ?? 'internal', 'automatic' => (bool) ($step['automatic'] ?? false),
                'operation' => $step['operation'] ?? null, 'plan' => $plan, 'condition' => Expression::describe($condition, array_column($template->steps(), 'title', 'code'), array_column($template->fields(), 'label', 'key')), 'past' => $plan === 'planned' && $due !== null && $due < Today::date(),
            ];
        }
        $existing = $valid && Expression::text($context['person'] ?? '') !== '' ? $this->starter->existing(RunStarter::startKey($template->code, $context)) : null;

        return ['steps' => $steps, 'late' => array_any($steps, fn (array $s): bool => $s['past']), 'duplicate' => $existing === null ? null : ['id' => $existing->id, 'number' => $existing->number]];
    }
}
