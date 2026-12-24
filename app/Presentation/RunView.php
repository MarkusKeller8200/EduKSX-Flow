<?php

namespace App\Presentation;

use App\Access\ActiveFunction;
use App\Access\Permissions;
use App\Engine\Competence;
use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\Expression;
use App\Engine\RunState;
use App\Engine\StepType;
use App\Models\Run;
use App\Models\RunStep;
use App\Support\Dates;
use App\Support\Today;

/** Abläufe und Schritte für die Oberfläche und die API, mit dem, was die aktive Funktion tun darf. */
final class RunView
{
    private const ACTIVE_STEP = ['ready', 'running', 'failed'];

    public function __construct(private readonly Directory $directory, private readonly Engine $engine, private readonly Permissions $permissions, private readonly ActiveFunction $function, private readonly Competence $competence) {}

    /** @return array<string, mixed> Zeile einer Liste */
    public function summary(RunState $state): array
    {
        $run = $state->run;
        $done = $state->steps->filter(fn (RunStep $s): bool => in_array($s->status, RunState::DONE, true))->count();
        $next = $state->isActive() ? $state->steps->filter(fn (RunStep $s): bool => in_array($s->status, [...self::ACTIVE_STEP, 'scheduled'], true))->sortBy('offset_days')->first() : null;

        return [
            'id' => $run->id, 'number' => $run->number, 'title' => $run->title, 'version' => $run->template_version, 'template' => $run->template_code, 'subject' => $state->subject(), 'status' => $run->status,
            'site' => $run->site_code, 'site_name' => $this->siteName($run),
            'reference_label' => $run->reference_date_label, 'reference_on' => $run->reference_on, 'started_on' => $run->started_on, 'ended_on' => $run->completed_on ?? $run->cancelled_on, 'trigger' => $run->trigger_source,
            'parent_run_id' => $run->parent_run_id, 'steps_done' => $done, 'steps_total' => $state->steps->count(),
            'overdue' => $state->isActive() ? $state->steps->filter(fn (RunStep $s): bool => $this->isOverdue($state, $s))->count() : 0,
            'next' => $next === null ? null : ['title' => $next->title, 'status' => $next->status, 'role' => $next->role_code, 'due_on' => $state->dueOn($next), 'deadline' => $this->deadline($state, $next)],
        ];
    }

    /** @return array<string, mixed> */
    public function step(RunState $state, RunStep $step): array
    {
        $type = StepType::from($step->step_type);
        $actsFor = $this->permissions->actsFor($step);
        $operation = $this->directory->operation($step->operation_key);
        $running = $state->run->status === 'running';
        $responsibility = $this->directory->responsibility($step->responsibility_number);
        $parameters = $step->parameters;
        $open = ! in_array($step->status, RunState::CLOSED, true);

        return [
            'id' => $step->id, 'code' => $step->code, 'position' => $step->position, 'title' => $step->title, 'type' => $step->step_type, 'type_label' => $type->label(), 'status' => $step->status,
            'role' => $step->role_code, 'role_name' => $this->directory->name($step->role_code), 'delegated_to' => $step->delegated_to, 'substitutes' => $open ? collect($this->engine->actors($step))->flatMap(fn (string $a): array => $this->directory->substitutesOf($a))->unique()->values()->all() : [],
            'offset_days' => $step->offset_days, 'due_on' => $state->dueOn($step), 'deadline_type' => $step->deadline_type, 'deadline' => $this->deadline($state, $step), 'escalation' => $step->escalation_levels === [] ? 0 : max($step->escalation_levels),
            'predecessors' => $step->predecessors, 'informed' => $step->informed, 'source' => $step->source_text, 'condition' => Expression::describe($step->condition, $state->titles(), $step->condition === null ? [] : $state->fieldLabels()), 'condition_lifted' => $step->is_forced && $step->condition !== null,
            'operation' => $operation === null ? ($step->operation_key === null ? null : ['key' => $step->operation_key, 'title' => 'nicht im Register', 'module' => '?', 'results' => []]) : ['key' => $operation->operation_key, 'title' => $operation->title, 'module' => $this->directory->module($operation->module_id)->name ?? '?', 'results' => $operation->results],
            'automatic' => $step->is_automatic && ! $step->is_manual_only, 'parameters' => $parameters, 'options' => $step->options, 'form_fields' => $step->form_fields ?? [], 'result' => $this->result($step), 'error' => $step->error, 'remark' => $step->remark,
            'done_on' => $step->done_on, 'done_by' => $step->done_by, 'child_run_id' => $step->child_run_id, 'is_added' => $step->is_added,
            'responsibility' => $step->responsibility_number === null || $step->responsibility_number === '' ? null : ['number' => $step->responsibility_number, 'title' => $responsibility?->title, 'features' => $this->features($responsibility->assignments[$step->role_code] ?? null)],
            'authority_change' => $step->authority_change, 'four_eyes' => $step->four_eyes, 'needs_four_eyes' => $type === StepType::Approval && $step->four_eyes === null && $step->approval_roles === [] && $this->competence->needsFourEyes($step),
            'approval' => $step->approval_roles === [] ? null : ['roles' => $step->approval_roles, 'needed' => Engine::quorum($step->approval_quorum, count($step->approval_roles)), 'votes' => array_map(fn (mixed $v): string => is_array($v) ? (string) $v['decision'] : '', $step->approval_votes ?? [])],
            'acts_for' => $actsFor, 'acts_for_name' => $actsFor === null ? null : $this->directory->name($actsFor), 'is_substitute' => $actsFor !== null && $actsFor !== $this->function->code() && ! $this->directory->isExternal($actsFor),
            'can' => [
                'complete' => $running && $step->status === 'ready' && $actsFor !== null,
                'advance' => $running && $step->status === 'scheduled' && $type !== StepType::Wait && $actsFor !== null,
                'confirm' => $running && $step->status === 'running' && $type === StepType::Call && ($actsFor !== null || $this->permissions->mayIntervene($state->run)),
                'retry' => $running && $step->status === 'failed' && ($actsFor !== null || $this->permissions->mayIntervene($state->run) || $this->function->code() === 'ICT'),
                'delegate' => $running && $step->status === 'ready' && $step->delegated_to === null && $step->approval_roles === [] && $this->isResponsible($step),
                'delegate_blocked' => ! $this->competence->mayDelegate($step),
                'revoke_delegation' => $running && $step->status === 'ready' && $step->delegated_to !== null && $this->isResponsible($step),
                'intervene' => $this->permissions->mayIntervene($state->run) && $state->isActive() && $open && ! ($step->status === 'running' && $type === StepType::Subprocess),
                'reopen' => $this->permissions->mayIntervene($state->run) && $state->run->status !== 'cancelled' && in_array($step->status, RunState::DONE, true),
            ],
        ];
    }

    /** @return array<string, mixed> Aufgabe in «Meine Aufgaben» */
    public function task(RunState $state, RunStep $step): array
    {
        return ['run' => ['id' => $state->run->id, 'number' => $state->run->number, 'title' => $state->run->title, 'subject' => $state->subject(), 'site_name' => $this->siteName($state->run)], ...$this->step($state, $step)];
    }

    /** Leer, solange die Organisation keine Schulhäuser führt */
    private function siteName(Run $run): ?string
    {
        return $run->site_code === null && $this->directory->sites()->isEmpty() ? null : $this->directory->siteName($run->site_code);
    }

    public function isOverdue(RunState $state, RunStep $step): bool
    {
        return in_array($step->status, self::ACTIVE_STEP, true) && ! ($step->status === 'running' && $step->step_type === StepType::Subprocess->value) && $state->dueOn($step) < Today::date();
    }

    /** @return 'overdue'|'at_risk'|'today'|'soon'|null Stand der Frist; «at_risk» = blockiert und Frist schon vorbei */
    public function deadline(RunState $state, RunStep $step): ?string
    {
        if (! $state->isActive() || in_array($step->status, RunState::CLOSED, true)) {
            return null;
        }
        $days = Dates::between(Today::date(), $state->dueOn($step));

        return match (true) {
            $days < 0 && $step->status === 'waiting' => 'at_risk',
            $days < 0 && $this->isOverdue($state, $step) => 'overdue',
            $days === 0 => 'today',
            $days > 0 && $days <= 7 => 'soon',
            default => null,
        };
    }

    /**
     * Startwerte mit Bezeichnung aus der Vorlage.
     *
     * @param  list<array<string, mixed>>  $fields
     * @return list<array{label: string, value: string}>
     */
    public function context(Run $run, array $fields): array
    {
        $labels = array_column($fields, 'label', 'key');
        $rows = [];
        foreach ($run->context as $key => $value) {
            $text = Expression::text($value);
            $rows[] = ['label' => Expression::text($labels[$key] ?? ($key === 'stichtag' ? $run->reference_date_label : $key)), 'value' => Dates::isValid($text) ? Dates::display($text) : $text];
        }

        return $rows;
    }

    /** @return list<string> Merkmale einer Kompetenz als Text */
    public function features(mixed $assignment): array
    {
        if (! is_array($assignment)) {
            return [];
        }
        $texts = [];
        foreach (['amount_limit' => 'bis CHF %s', 'valid_until' => 'befristet bis %s', 'condition' => '%s', 'scope' => 'gilt für %s'] as $key => $format) {
            $value = Expression::text($assignment[$key] ?? '');
            if ($value !== '') {
                $texts[] = sprintf($format, $key === 'amount_limit' ? number_format((float) $value, 0, '.', '’') : (Dates::isValid($value) ? Dates::display($value) : $value));
            }
        }
        foreach (['four_eyes' => 'Vier-Augen-Prinzip', 'collective' => 'nur gemeinsam'] as $key => $label) {
            if ((bool) ($assignment[$key] ?? false)) {
                $texts[] = $label;
            }
        }
        if (($assignment['delegable'] ?? null) === false) {
            $texts[] = 'nicht delegierbar';
        }

        return $texts;
    }

    private function isResponsible(RunStep $step): bool
    {
        $code = $this->function->code();

        return $code !== null && $this->permissions->allows('runs.start') && ($code === $step->role_code || $this->directory->substitutes($code, $step->role_code));
    }

    /** @return array<string, string>|null */
    private function result(RunStep $step): ?array
    {
        if ($step->result === null) {
            return null;
        }
        $result = [];
        foreach ($step->result as $key => $value) {
            $text = Expression::text($value);
            $result[(string) $key] = Dates::isValid($text) ? Dates::display($text) : (in_array($key, ['decision'], true) ? Engine::decisionLabel($text) : $text);
        }

        return $result;
    }
}
