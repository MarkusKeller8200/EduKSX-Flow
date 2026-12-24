<?php

namespace App\Engine;

use App\Models\Run;
use App\Models\RunStep;
use App\Support\Dates;
use App\Support\Today;

/**
 * Eingriffe in laufende Abläufe (KONZEPT-FLOW 3.4): immer mit Begründung und Eintrag im Journal. Wer eingreifen darf, prüft
 * App\Access\Permissions. Aufrufe an andere Module nimmt Flow nie von selbst zurück und wiederholt sie nie von selbst.
 */
final class Interventions
{
    /** Schrittarten, die sich in einen laufenden Ablauf einfügen lassen */
    public const ADDABLE = [StepType::Task, StepType::Evidence, StepType::Appointment, StepType::Approval];

    private const OPEN = ['waiting', 'ready', 'scheduled', 'running', 'failed'];

    public function __construct(private readonly Directory $directory, private readonly Recorder $recorder, private readonly Competence $competence) {}

    public function pause(RunState $state, string $reason, ActingAs $by): void
    {
        $this->require($state->run->status === 'running', 'Nur ein laufender Ablauf lässt sich pausieren.');
        $state->run->status = 'paused';
        $this->recorder->journal($state->run, 'intervention', 'Ablauf pausiert.', $reason, $by);
    }

    public function resume(RunState $state, string $reason, ActingAs $by): void
    {
        $this->require($state->run->status === 'paused', 'Der Ablauf ist nicht pausiert.');
        $state->run->status = 'running';
        $this->recorder->journal($state->run, 'intervention', 'Ablauf fortgesetzt.', $reason, $by);
    }

    public function cancel(RunState $state, string $reason, ActingAs $by): void
    {
        $this->requireActive($state);
        $run = $state->run;
        $run->status = 'cancelled';
        $run->cancelled_on = Today::date();
        $run->cancel_reason = $reason;
        $executed = $state->steps->filter(fn (RunStep $s): bool => $s->status === 'done' && $s->step_type === StepType::Call->value);
        foreach ($state->steps as $step) {
            $child = $step->child_run_id === null ? null : Run::query()->find($step->child_run_id);
            if ($child !== null && in_array($child->status, ['running', 'paused'], true)) {
                $childState = RunState::load($child);
                $this->cancel($childState, 'Hauptablauf abgebrochen: '.$reason, $by);
                $childState->save();
            }
            if (in_array($step->status, self::OPEN, true)) {
                $step->status = 'cancelled';
            }
        }
        $this->recorder->journal($run, 'cancellation', 'Ablauf abgebrochen.', $reason, $by);
        if ($executed->isNotEmpty()) {
            $this->recorder->journal($run, 'compensation', 'Bereits ausgeführte Aufrufe wurden nicht rückgängig gemacht: '.$executed->pluck('title')->implode('; ').'. Prüfen, ob sie in den Modulen zurückzunehmen sind.');
            $this->recorder->notify(['SV'], $run, "Abbruch {$run->number} ({$state->subject()}): {$executed->count()} bereits ausgeführte Aufrufe prüfen.");
        }
        $this->recorder->notify(RunStarter::INFORMED, $run, "Ablauf «{$run->title}» für {$state->subject()} abgebrochen.");
    }

    public function moveReferenceDate(RunState $state, string $date, string $reason, ActingAs $by): void
    {
        $this->requireActive($state);
        $previous = $state->run->reference_on;
        if ($previous === $date) {
            return;
        }
        $state->run->reference_on = $date;
        $state->run->context = [...$state->run->context, 'stichtag' => $date];
        foreach ($state->steps as $step) {
            if (! in_array($step->status, RunState::CLOSED, true)) {
                $step->escalation_levels = [];
            }
        }
        $this->recorder->journal($state->run, 'intervention', $state->run->reference_date_label.' von '.Dates::display($previous).' auf '.Dates::display($date).' verschoben.', $reason, $by);
    }

    /**
     * Angaben berichtigen (E9): gilt für offene Schritte. Erledigtes bleibt; Schritte, die wegen einer Bedingung entfielen,
     * prüft der Motor neu. Laufende Unterprozesse übernehmen die Berichtigung, soweit sie dieselbe Angabe führen.
     *
     * @param  array<string, mixed>  $context  geprüfte Angaben, ohne den Stichtag
     */
    public function correct(RunState $state, array $context, string $reason, ActingAs $by): void
    {
        $this->requireActive($state);
        $previous = $state->run->context;
        unset($context['stichtag']);
        $changed = array_filter($context, fn (mixed $v, string $k): bool => Expression::text($v) !== Expression::text($previous[$k] ?? ''), ARRAY_FILTER_USE_BOTH);
        if ($changed === []) {
            return;
        }
        $state->run->context = [...$previous, ...$changed];
        $sent = [];
        foreach ($state->steps as $step) {
            if ($step->step_type === StepType::Call->value && in_array($step->status, ['done', 'running'], true) && $this->uses($step, array_keys($changed))) {
                $sent[] = $step->title;
            }
            if ($step->status === 'skipped' && $step->done_on === null) {   // von der Bedingung, nicht von Hand übersprungen
                $step->status = 'waiting';
                $step->remark = null;
                $step->is_branch_skipped = false;
            }
            if (! in_array($step->status, RunState::CLOSED, true) && ($step->approval_votes ?? []) === []) {
                $step->competence_checked = false;   // eine Grenze der Kompetenz kann vom Betrag abhängen
            }
            $child = $step->child_run_id === null ? null : Run::query()->find($step->child_run_id);
            if ($child !== null && in_array($child->status, ['running', 'paused'], true)) {
                $childState = RunState::load($child);
                $same = array_filter($changed, fn (string $k): bool => array_key_exists($k, $child->context) && Expression::text($child->context[$k]) === Expression::text($previous[$k] ?? ''), ARRAY_FILTER_USE_KEY);
                $this->correct($childState, $same, 'Im Hauptablauf berichtigt: '.$reason, $by);
                $childState->save();
            }
        }
        $this->recorder->journal($state->run, 'intervention', 'Angaben berichtigt: '.$this->describe($state, $changed, $previous).'.', $reason, $by);
        if ($sent !== []) {
            $this->recorder->journal($state->run, 'compensation', 'Mit den bisherigen Angaben schon ausgeführt: '.implode('; ', $sent).'. Prüfen, ob sie in den Modulen zu berichtigen sind.');
            $this->recorder->notify(['SV'], $state->run, "Angaben berichtigt in {$state->run->number} ({$state->subject()}): ".count($sent).' bereits ausgeführte Aufrufe prüfen.');
        }
    }

    /** Schulhaus ändern, samt laufenden Unterprozessen. */
    public function changeSite(RunState $state, ?string $site, string $reason, ActingAs $by): void
    {
        $this->requireActive($state);
        $previous = $state->run->site_code;
        if ($site !== $previous) {
            $state->run->site_code = $site;
            $this->recorder->journal($state->run, 'intervention', "Schulhaus von «{$this->directory->siteName($previous)}» auf «{$this->directory->siteName($site)}» geändert.", $reason, $by);
        }
        foreach ($state->steps as $step) {
            $child = $step->child_run_id === null ? null : Run::query()->find($step->child_run_id);
            if ($child !== null && in_array($child->status, ['running', 'paused'], true)) {
                $childState = RunState::load($child);
                $this->changeSite($childState, $site, 'Im Hauptablauf geändert: '.$reason, $by);
                $childState->save();
            }
        }
    }

    /**
     * Freitext nur mit der Bezeichnung: Ein falscher Name soll nicht im Journal weiterleben.
     *
     * @param  array<string, mixed>  $changed
     * @param  array<array-key, mixed>  $previous
     */
    private function describe(RunState $state, array $changed, array $previous): string
    {
        $fields = array_column($state->fields(), null, 'key');
        $texts = [];
        foreach ($changed as $key => $value) {
            $label = Expression::text($fields[$key]['label'] ?? $key);
            $show = function (mixed $v): string {
                $text = Expression::text($v);

                return $text === '' ? 'leer' : (Dates::isValid($text) ? Dates::display($text) : $text);
            };
            $texts[] = ($fields[$key]['type'] ?? 'text') === 'text' ? $label : "{$label} von {$show($previous[$key] ?? '')} auf {$show($value)}";
        }

        return implode(', ', $texts);
    }

    /** @param  list<string>  $keys */
    private function uses(RunStep $step, array $keys): bool
    {
        $template = implode(' ', array_map(Expression::text(...), $step->parameter_template));

        return array_any($keys, fn (string $key): bool => preg_match('/\{\s*'.preg_quote($key, '/').'\s*\}/', $template) === 1);
    }

    /** @param  array{title: string, type: string, role: string, due_on: string, after: string|null}  $data */
    public function addStep(RunState $state, array $data, string $reason, ActingAs $by): RunStep
    {
        $this->requireActive($state);
        $this->require(in_array(StepType::tryFrom($data['type']), self::ADDABLE, true), 'Diese Art lässt sich nicht einfügen.');
        $after = $data['after'] === null ? null : $this->step($state, $data['after']);
        $number = 1;
        while ($state->step('z'.$number) !== null) {
            $number++;
        }
        $position = $after === null ? $state->steps->count() + 1 : $after->position + 1;
        foreach ($state->steps as $step) {
            if ($step->position >= $position) {
                $step->position++;
            }
        }
        $step = RunStep::query()->create([
            'run_id' => $state->run->id, 'position' => $position,
            ...RunStarter::stepAttributes([
                'code' => 'z'.$number, 'title' => $data['title'], 'role' => $data['role'], 'offset_days' => Dates::between($state->run->reference_on, $data['due_on']),
                'type' => $data['type'], 'predecessors' => $after === null ? [] : [$after->code], 'source' => 'Eingefügt im laufenden Ablauf: '.$reason,
            ]),
            'is_added' => true, 'is_forced' => true,
        ]);
        $state->steps = $state->steps->put($step->code, $step)->sortBy('position');
        $this->recorder->journal($state->run, 'intervention', "Schritt «{$step->title}» eingefügt ({$this->directory->name($step->role_code)}, Frist ".Dates::display($data['due_on']).').', $reason, $by);

        return $step;
    }

    public function skip(RunState $state, RunStep $step, string $reason, ActingAs $by): void
    {
        $this->requireActive($state);
        $this->requireOpen($step);
        if ($step->status === 'running' && $step->step_type === StepType::Call->value) {
            $this->recorder->call($state->run, $step, 'failed', ['error' => 'Rückmeldung nicht mehr erwartet (übersprungen)']);
        }
        $step->status = 'skipped';
        $step->is_branch_skipped = false;
        $step->remark = 'Übersprungen: '.$reason;
        $step->error = null;
        $step->done_on = Today::date();
        $step->done_by = $by->label;
        $this->recorder->journal($state->run, 'intervention', "Schritt «{$step->title}» übersprungen.", $reason, $by);
    }

    public function changeRole(RunState $state, RunStep $step, string $role, string $reason, ActingAs $by): void
    {
        $this->requireActive($state);
        $this->requireOpen($step);
        $this->requireFunction($role);
        if ($role === $step->role_code) {
            return;
        }
        $previous = $step->role_code;
        $step->role_code = $role;
        $step->delegated_to = null;
        $step->escalation_levels = [];
        $this->recorder->journal($state->run, 'intervention', "Zuständigkeit «{$step->title}»: {$this->directory->name($previous)} → {$this->directory->name($role)}.", $reason, $by);
        $this->recorder->notify([$role], $state->run, "Neu zuständig: «{$step->title}» ({$state->subject()}).");
    }

    /** Wieder öffnen: erledigte Nachfolger bleiben erledigt, ein ausgeführter Aufruf läuft nur noch von Hand. */
    public function reopen(RunState $state, RunStep $step, string $reason, ActingAs $by): void
    {
        $this->require($state->run->status !== 'cancelled', 'Ein abgebrochener Ablauf lässt sich nicht wieder öffnen.');
        $this->require(in_array($step->status, RunState::DONE, true), 'Nur ein erledigter oder übersprungener Schritt lässt sich wieder öffnen.');
        $step->status = 'waiting';
        $step->result = null;
        $step->done_on = null;
        $step->done_by = null;
        $step->remark = null;
        $step->child_run_id = null;
        $step->approval_votes = null;
        $step->four_eyes = null;
        $step->is_branch_skipped = false;
        $step->is_manual_only = true;
        $step->is_forced = true;
        $step->escalation_levels = [];
        if ($state->run->status === 'completed') {
            $state->run->status = 'running';
            $state->run->completed_on = null;
        }
        $this->recorder->journal($state->run, 'intervention', "Schritt «{$step->title}» wieder geöffnet.", $reason, $by);
    }

    /** Ausführung übertragen; die Verantwortung bleibt bei der zuständigen Funktion (KONZEPT-FLOW 3.5). */
    public function delegate(RunState $state, RunStep $step, string $to, string $reason, ActingAs $by): void
    {
        $this->requireActive($state);
        $this->require($step->status === 'ready' && $step->approval_roles === [], 'Dieser Schritt lässt sich jetzt nicht delegieren.');
        $this->require($this->competence->mayDelegate($step), 'Diese Aufgabe ist laut Funktionendiagramm nicht delegierbar.');
        $this->requireFunction($to);
        $this->require($to !== $step->role_code, 'Bitte eine andere Funktion wählen.');
        $step->delegated_to = $to;
        $step->escalation_levels = [];
        $this->recorder->journal($state->run, 'intervention', "«{$step->title}» delegiert an {$this->directory->name($to)}.", $reason, $by);
        $this->recorder->notify([$to], $state->run, "An Sie delegiert: «{$step->title}» ({$state->subject()}), Frist ".Dates::display($state->dueOn($step)).'.');
    }

    public function revokeDelegation(RunState $state, RunStep $step, ActingAs $by): void
    {
        $this->requireActive($state);
        $this->require($step->delegated_to !== null && $step->status === 'ready', 'Dieser Schritt ist nicht delegiert.');
        $name = $this->directory->name($step->delegated_to);
        $step->delegated_to = null;
        $this->recorder->journal($state->run, 'intervention', "Delegation von «{$step->title}» an {$name} zurückgenommen.", null, $by);
    }

    private function step(RunState $state, string $code): RunStep
    {
        return $state->step($code) ?? throw new EngineError('Den Schritt gibt es in diesem Ablauf nicht.');
    }

    private function requireFunction(string $code): void
    {
        $this->require((bool) $this->directory->functions()->get($code)?->is_active, 'Diese Funktion gibt es nicht oder sie ist nicht aktiv.');
    }

    private function requireActive(RunState $state): void
    {
        $this->require($state->isActive(), 'Der Ablauf ist beendet.');
    }

    private function requireOpen(RunStep $step): void
    {
        $this->require(in_array($step->status, self::OPEN, true) && ! ($step->status === 'running' && $step->step_type === StepType::Subprocess->value), 'Dieser Schritt lässt sich jetzt nicht ändern.');
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new EngineError($message);
        }
    }
}
