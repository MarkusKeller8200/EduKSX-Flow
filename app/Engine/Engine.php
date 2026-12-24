<?php

namespace App\Engine;

use App\Models\Notice;
use App\Models\Run;
use App\Models\RunStep;
use App\Outbox\Outbox;
use App\Support\Dates;
use App\Support\Organization;
use App\Support\Today;
use App\Templates\ReleasedTemplate;
use App\Templates\TemplateCatalog;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Database\ConcurrencyErrorDetector;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Ablauf-Motor (KONZEPT-FLOW 3): bestimmt den Stand aller offenen Schritte, führt automatische Schritte aus, sobald
 * Vorgänger erledigt sind und die Frist erreicht ist, startet Unterprozesse und nachgelagerte Abläufe und eskaliert.
 * Jeder Lauf ist wiederholbar: ohne neue Tatsachen ändert er nichts.
 */
final class Engine
{
    private const MAX_ROUNDS = 20;

    /** Höchstdauer der Sperre: nach einem Absturz läuft der Motor danach von selbst weiter */
    public const LOCK_SECONDS = 120;

    private const WAIT_SECONDS = 15;

    /** Weiterer Lauf nötig: Unterprozess gestartet, Ablauf abgeschlossen oder ausgelöst. */
    private bool $again = false;

    public function __construct(
        private readonly Directory $directory,
        private readonly Recorder $recorder,
        private readonly RunStarter $starter,
        private readonly Competence $competence,
        private readonly OperationGateway $gateway,
        private readonly TemplateCatalog $catalog,
        private readonly Outbox $outbox,
    ) {}

    /**
     * Änderung an einem Ablauf ausführen und danach den Motor laufen lassen. Nur ein Lauf je Organisation gleichzeitig,
     * damit kein automatischer Aufruf doppelt hinausgeht.
     *
     * @template T
     *
     * @param  callable(): T  $change
     * @return T
     */
    public function apply(callable $change): mixed
    {
        try {
            return Cache::lock('flow-engine:'.Organization::id(), self::LOCK_SECONDS)->block(self::WAIT_SECONDS, fn (): mixed => DB::transaction(function () use ($change): mixed {
                $result = $change();
                $this->settle();

                return $result;
            }));
        } catch (LockTimeoutException) {
            throw new EngineError('Flow verarbeitet gerade andere Schritte. Bitte in einer Minute nochmals versuchen.');
        }
    }

    public function tick(): void
    {
        $this->apply(fn (): null => null);
    }

    public function requestRound(): void
    {
        $this->again = true;
    }

    private function settle(): void
    {
        $round = 0;
        $broken = [];
        do {
            $this->again = false;
            foreach (RunState::loadMany(Run::query()->where('status', 'running')->orderBy('number')->get()) as $state) {
                if (isset($broken[$state->run->id])) {
                    continue;
                }
                try {
                    DB::transaction(fn () => $this->advance($state));
                } catch (Throwable $e) {
                    if (app(ConcurrencyErrorDetector::class)->causedByConcurrencyError($e)) {
                        throw $e;   // nicht der Ablauf ist fehlerhaft: alles zurück, der nächste Lauf holt es nach
                    }
                    $broken[$state->run->id] = true;
                    $this->reportBroken($state->run, $e);
                }
            }
        } while ($this->again && ++$round < self::MAX_ROUNDS);
    }

    /** Ein Ablauf mit einem Fehler hält die übrigen nicht auf: Er bleibt unverändert, die ICT erfährt es einmal je Tag. */
    private function reportBroken(Run $run, Throwable $e): void
    {
        // ohne Meldung und Werte des Fehlers: sie können Angaben zu Personen enthalten
        Log::error('flow.run_broken', ['run_id' => $run->id, 'exception' => $e::class, 'at' => basename($e->getFile()).':'.$e->getLine()]);
        $text = "Ablauf {$run->number} lässt sich nicht weiterführen. Die übrigen Abläufe laufen weiter. Bitte melden.";
        if (Notice::query()->where('run_id', $run->id)->where('day', Today::date())->where('text', $text)->doesntExist()) {
            $this->recorder->notify(['ICT'], Run::query()->find($run->id), $text);
        }
    }

    private function advance(RunState $state): void
    {
        $limit = $state->steps->count() * 2 + 10;
        do {
            $changed = false;
            foreach ($state->steps as $step) {
                $changed = $this->evaluate($state, $step) || $changed;
            }
        } while ($changed && --$limit > 0);
        $this->escalate($state);
        if ($state->steps->every(fn (RunStep $s): bool => in_array($s->status, RunState::DONE, true))) {
            $this->finish($state);
        }
        $state->save();
    }

    /** Stand eines Schritts neu bestimmen; true = er hat sich verändert. */
    private function evaluate(RunState $state, RunStep $step): bool
    {
        if (in_array($step->status, ['done', 'skipped', 'failed', 'cancelled'], true)) {
            return false;
        }
        $type = StepType::from($step->step_type);
        if ($step->status === 'running') {
            return $type === StepType::Subprocess && $this->checkSubprocess($state, $step);
        }
        $before = $step->status;
        $condition = $step->is_forced ? null : $step->condition;
        $branch = Expression::refersToStep($condition);
        if ($condition !== null && ! $branch && ! $state->expression()->matches($condition)) {
            return $this->skip($step, 'Bedingung: '.Expression::describe($condition, labels: $state->fieldLabels()), false);
        }
        $predecessors = array_filter(array_map(fn (mixed $code): ?RunStep => $state->step(Expression::text($code)), $step->predecessors));
        if (! $step->is_forced && $predecessors !== [] && array_all($predecessors, fn (RunStep $p): bool => $p->status === 'skipped' && $p->is_branch_skipped)) {
            return $this->skip($step, 'Zweig entfällt', true);
        }
        if (array_any($predecessors, fn (RunStep $p): bool => ! in_array($p->status, RunState::DONE, true))) {
            return $this->move($step, 'waiting', $before);
        }
        if ($branch) {
            $origin = $state->step(Str::before(Expression::text($condition['field'] ?? ''), '.'));
            if ($origin !== null && ! in_array($origin->status, RunState::DONE, true)) {
                return $this->move($step, 'waiting', $before);
            }
            if (! $state->expression()->matches($condition)) {
                return $this->skip($step, 'Zweig: '.Expression::describe($condition, $state->titles()), true);
            }
        }

        $due = Today::date() >= $state->dueOn($step);
        if ($type === StepType::Call && $step->is_automatic && ! $step->is_manual_only) {
            if (! $due) {
                return $this->move($step, 'scheduled', $before);
            }
            $this->call($state, $step, new ActingAs('', 'automatisch'));

            return true;
        }
        if ($type === StepType::Wait) {
            if (! $due) {
                return $this->move($step, 'scheduled', $before);
            }
            $day = Dates::display($state->dueOn($step));
            $step->result = ['reached' => $state->dueOn($step)];
            $this->complete($state, $step, 'Frist erreicht');
            $this->recorder->journal($state->run, 'deadline', "«{$step->title}»: Frist {$day} erreicht.");

            return true;
        }
        if ($type === StepType::Notification && ! $step->is_manual_only) {
            if (! $due) {
                return $this->move($step, 'scheduled', $before);
            }
            $this->sendNotification($state, $step, ActingAs::flow());

            return true;
        }
        if ($type === StepType::Subprocess) {
            $this->startSubprocess($state, $step);

            return true;
        }
        if ($type === StepType::Approval && ! $step->competence_checked) {
            $this->competence->check($state, $step);
        }

        return $this->move($step, 'ready', $before);
    }

    private function move(RunStep $step, string $status, string $before): bool
    {
        $step->status = $status;

        return $before !== $status;
    }

    private function skip(RunStep $step, string $reason, bool $branch): bool
    {
        $step->status = 'skipped';
        $step->remark = $reason;
        $step->is_branch_skipped = $branch;

        return true;
    }

    /**
     * Schritt mit den Angaben der zuständigen Person erledigen (Aufgabe, Genehmigung, Entscheidung, Nachweis, Termin)
     * bzw. den Aufruf oder die Benachrichtigung auslösen.
     *
     * @param  array<string, string>  $input
     */
    public function execute(RunState $state, RunStep $step, ActingAs $by, array $input = []): void
    {
        $type = StepType::from($step->step_type);
        if ($type === StepType::Call) {
            $this->call($state, $step, $by);

            return;
        }
        if ($type === StepType::Notification) {
            $this->sendNotification($state, $step, $by);

            return;
        }
        if ($type === StepType::Approval) {
            $input = $this->approve($state, $step, $by, $input);
            if ($input === null) {
                return;   // weitere Stimme bzw. zweite Prüfung nötig, oder schon abgeschlossen
            }
        }
        $step->result = $input === [] ? ['done' => 'ja'] : $input;
        $this->complete($state, $step, $by->label);
        if ($type === StepType::Approval || $type === StepType::Decision) {
            $value = $input['decision'] ?? $input['choice'] ?? '';
            $this->recorder->journal($state->run, 'decision', "«{$step->title}»: ".self::decisionLabel($value).'.', $input['reason'] ?? null, $by);
        }
    }

    /** Aufruf in einem anderen Modul auslösen. */
    public function call(RunState $state, RunStep $step, ActingAs $by): void
    {
        $operation = $this->directory->operation($step->operation_key);
        if ($operation === null) {
            $this->fail($state, $step, 'Der Vorgang ist im Register nicht (mehr) vorhanden.');

            return;
        }
        $expression = $state->expression();
        $parameters = [];
        $missing = [];
        // Nur was der Vorgang im Register nennt, geht an das Modul und ins Aufrufprotokoll (FLW-P-06)
        foreach (array_intersect_key($step->parameter_template, array_flip(array_map(Expression::text(...), $operation->parameters))) as $name => $value) {
            [$parameters[$name], $gaps] = $expression->resolve($value, in_array($name, ['date', 'from', 'until', 'valid_from'], true));
            if ($gaps !== []) {
                $missing[] = $name;
            }
        }
        $step->parameters = $parameters;
        $module = $this->directory->module($operation->module_id);
        if ($module !== null && ! $module->is_reachable) {
            $this->fail($state, $step, "EduKSX-{$module->name} ist nicht erreichbar.");
            $this->recorder->notify(['ICT'], $state->run, "Aufruf «{$operation->title}» für {$state->subject()} fehlgeschlagen: EduKSX-{$module->name} ist nicht erreichbar.");

            return;
        }
        if ($missing !== []) {
            $this->fail($state, $step, 'Angaben unvollständig: '.implode(', ', $missing));

            return;
        }
        $step->error = null;
        $result = $this->gateway->call($state->run, $step, $operation);
        if ($result === null) {
            $step->status = 'running';
            $call = $this->recorder->call($state->run, $step, 'accepted', null);
            $this->outbox->put('flow.operation.invoked', ['call_id' => $call->event_id, 'operation' => $operation->operation_key], $module?->module_key);

            return;
        }
        $step->result = $result;
        $this->recorder->call($state->run, $step, 'ok', $result);
        $this->complete($state, $step, $by->label);
    }

    /**
     * Rückmeldung zu einem laufenden Aufruf.
     *
     * @param  array<string, string>  $values
     */
    public function callback(RunState $state, RunStep $step, array $values, ActingAs $by): void
    {
        $operation = $this->directory->operation($step->operation_key);
        if ($step->status !== 'running' || $operation === null) {
            throw new EngineError('Zu diesem Schritt wird keine Rückmeldung erwartet.');
        }
        $step->result = $this->gateway->callback($state->run, $step, $operation, array_intersect_key($values, array_flip(array_map(Expression::text(...), $operation->results))));
        $this->recorder->call($state->run, $step, 'callback', $step->result);
        $this->complete($state, $step, $by->label);
    }

    /** Das andere Modul lehnt den Aufruf ab oder ist nicht erreichbar. */
    public function reject(RunState $state, RunStep $step, string $message): void
    {
        $this->fail($state, $step, $message);
        $this->recorder->notify(['ICT'], $state->run, "Aufruf «{$step->title}» für {$state->subject()} fehlgeschlagen.");
    }

    /** Fehlgeschlagenen Schritt erneut versuchen. */
    public function retry(RunState $state, RunStep $step, ActingAs $by): void
    {
        if ($step->status !== 'failed') {
            throw new EngineError('Nur ein fehlgeschlagener Schritt lässt sich wiederholen.');
        }
        $step->error = null;
        $step->status = 'waiting';
        if ($step->step_type === StepType::Call->value && (! $step->is_automatic || $step->is_manual_only)) {
            $this->call($state, $step, $by);
        }
    }

    /**
     * Mehrfachgenehmigung und Vier-Augen-Prinzip.
     *
     * @param  array<string, string>  $input
     * @return array<string, string>|null null = hier schon behandelt, sonst die Angaben für den normalen Abschluss
     */
    private function approve(RunState $state, RunStep $step, ActingAs $by, array $input): ?array
    {
        $decision = $input['decision'] ?? '';
        $reason = $input['reason'] ?? '';
        if ($step->approval_roles !== []) {
            return $this->vote($state, $step, $by, $decision, $reason);
        }
        $first = $step->four_eyes['first'] ?? null;
        if ($first === null && $decision === 'approved' && $this->competence->needsFourEyes($step)) {
            $second = $this->competence->secondReviewer($step);
            $firstName = $this->directory->name($step->role_code);
            $secondName = $this->directory->name($second);
            $step->four_eyes = ['first' => ['function' => $step->role_code, 'decision' => $decision, 'reason' => $reason, 'on' => Today::date(), 'by' => $by->label], 'second' => $second];
            $step->role_code = $second;
            $step->delegated_to = null;
            $step->escalation_levels = [];
            $this->recorder->journal($state->run, 'decision', "«{$step->title}»: erste Genehmigung durch {$firstName}. Vier-Augen-Prinzip: zweite Prüfung durch {$secondName}.", $reason, $by);
            $this->recorder->notify([$second], $state->run, "«{$step->title}» ({$state->subject()}): zweite Prüfung nach dem Vier-Augen-Prinzip, genehmigt durch {$firstName}.");

            return null;
        }
        if ($first !== null) {
            if ($first['by'] === $by->label) {
                throw new EngineError('Die zweite Prüfung muss eine andere Person vornehmen (Vier-Augen-Prinzip).');
            }
            $parts = array_filter([$first['reason'] !== '' ? "1. {$first['function']}: {$first['reason']}" : '', $reason !== '' ? "2. {$by->function}: {$reason}" : '']);
            $input['reason'] = implode('; ', $parts);
        }

        return $input;
    }

    private function vote(RunState $state, RunStep $step, ActingAs $by, string $decision, string $reason): null
    {
        $votes = $step->approval_votes ?? [];
        if (array_any($votes, fn (mixed $v): bool => is_array($v) && $v['by'] === $by->label)) {
            throw new EngineError('Sie haben für diesen Schritt schon gestimmt. Jede Stimme braucht eine eigene Person.');
        }
        $votes[$by->function] = ['decision' => $decision, 'reason' => $reason, 'on' => Today::date(), 'by' => $by->label];
        $step->approval_votes = $votes;
        $this->recorder->journal($state->run, 'decision', "«{$step->title}»: {$this->directory->name($by->function)} – ".self::decisionLabel($decision).'.', $reason, $by);
        $total = count($step->approval_roles);
        $needed = self::quorum($step->approval_quorum, $total);
        $yes = count(array_filter($votes, fn (array $v): bool => $v['decision'] === 'approved'));
        $no = count($votes) - $yes;
        $outcome = $yes >= $needed ? 'approved' : ($no > $total - $needed ? 'rejected' : null);
        if ($outcome === null) {
            $this->recorder->notify($this->actors($step), $state->run, "«{$step->title}» ({$state->subject()}): Ihre Stimme fehlt noch ({$yes} von {$needed} Genehmigungen).");

            return null;
        }
        $reasons = [];
        foreach ($votes as $function => $vote) {
            $reasons[] = "{$function}: ".self::decisionLabel($vote['decision']).($vote['reason'] !== '' ? ' – '.$vote['reason'] : '');
        }
        $step->result = ['decision' => $outcome, 'reason' => implode('; ', $reasons), 'votes' => "{$yes} ja, {$no} nein"];
        $this->complete($state, $step, $by->label);
        $this->recorder->journal($state->run, 'decision', "«{$step->title}»: ".self::decisionLabel($outcome)." ({$yes} ja, {$no} nein).");

        return null;
    }

    public static function quorum(?string $quorum, int $total): int
    {
        return match ($quorum) {
            'majority' => intdiv($total, 2) + 1,
            'all', null, '' => $total,
            default => min((int) $quorum, $total),
        };
    }

    /** @return list<string> Funktionen, die jetzt handeln müssen */
    public function actors(RunStep $step): array
    {
        if ($step->step_type === StepType::Approval->value && $step->approval_roles !== []) {
            return array_values(array_filter(array_map(Expression::text(...), $step->approval_roles), fn (string $code): bool => ! isset($step->approval_votes[$code])));
        }

        return [$step->delegated_to ?? $step->role_code];
    }

    /** Für welche Funktion handelt die angemeldete bei diesem Schritt: selbst, in Vertretung oder für Externe? */
    public function actsFor(RunStep $step, string $function): ?string
    {
        $actors = $this->actors($step);
        if (in_array($function, $actors, true)) {
            return $function;
        }

        return array_find($actors, fn (string $a): bool => $this->directory->substitutes($function, $a))
            ?? array_find($actors, fn (string $a): bool => $this->directory->isExternal($a));
    }

    private function complete(RunState $state, RunStep $step, string $by): void
    {
        $step->status = 'done';
        $step->done_on = Today::date();
        $step->done_by = $by;
        $step->error = null;
        if ($step->informed !== []) {
            $this->recorder->notify(array_map(Expression::text(...), $step->informed), $state->run, "{$state->subject()}: «{$step->title}» erledigt ({$by}).");
        }
    }

    private function fail(RunState $state, RunStep $step, string $message): void
    {
        $step->status = 'failed';
        $step->error = $message;
        if ($step->step_type === StepType::Call->value) {
            $this->recorder->call($state->run, $step, 'failed', ['error' => $message]);
        }
    }

    private function sendNotification(RunState $state, RunStep $step, ActingAs $by): void
    {
        $to = array_values(array_unique([$step->role_code, ...array_map(Expression::text(...), $step->informed)]));
        $this->recorder->notify($to, $state->run, "{$state->subject()}: {$step->title}.");
        $step->result = ['sent_to' => implode(', ', $to)];
        $step->status = 'done';
        $step->done_on = Today::date();
        $step->done_by = $by->label;
        $this->recorder->journal($state->run, 'notification', "«{$step->title}» an {$this->directory->names($to)}.", null, $by);
    }

    private function startSubprocess(RunState $state, RunStep $step): void
    {
        $template = $this->catalog->find((string) $step->sub_template_code);
        if ($template === null) {
            $this->fail($state, $step, 'Die Vorlage des Unterprozesses fehlt oder ist nicht freigegeben.');

            return;
        }
        $context = [...$template->defaults(), ...$this->shared($template->fields(), $state->run->context), 'stichtag' => Dates::add($state->run->reference_on, $step->sub_offset_days)];
        $child = $this->starter->create($template, $context, ['parent_run_id' => $state->run->id, 'parent_step_code' => $step->code, 'site_code' => $state->run->site_code, 'trigger_source' => "Unterprozess von {$state->run->number}"], true);
        $this->recorder->journal($child->run, 'start', "Als Unterprozess von {$state->run->number} «{$state->run->title}» gestartet.");
        $this->recorder->journal($state->run, 'subprocess', "«{$step->title}»: {$child->run->number} «{$child->run->title}» (Version {$child->run->template_version}) gestartet.");
        $step->child_run_id = $child->run->id;
        $step->status = 'running';
        $step->error = null;
        $this->again = true;
    }

    private function checkSubprocess(RunState $state, RunStep $step): bool
    {
        $child = Run::query()->find($step->child_run_id);
        if ($child === null || $child->status === 'cancelled') {
            $this->fail($state, $step, $child === null ? 'Der Unterprozess wurde nicht gefunden.' : "Der Unterprozess {$child->number} wurde abgebrochen.");

            return true;
        }
        if ($child->status !== 'completed') {
            return false;
        }
        $step->result = ['run' => $child->number];
        $this->complete($state, $step, 'Unterprozess abgeschlossen');
        $this->recorder->journal($state->run, 'subprocess', "{$child->number} «{$child->title}» abgeschlossen.");

        return true;
    }

    /** Eskalation (KONZEPT-FLOW 3.3): je Lauf wird nur die höchste neu erreichte Stufe gemeldet. */
    private function escalate(RunState $state): void
    {
        foreach ($state->steps as $step) {
            if (! in_array($step->status, ['ready', 'running', 'failed'], true) || ($step->status === 'running' && $step->step_type === StepType::Subprocess->value)) {
                continue;
            }
            $days = Dates::between($state->dueOn($step), Today::date());
            $reached = $this->directory->escalationRules($step->deadline_type)
                ->filter(fn ($rule): bool => $days >= $rule->offset_days && ! in_array($rule->level, $step->escalation_levels, true));
            $rule = $reached->last();
            if ($rule === null) {
                continue;
            }
            $step->escalation_levels = [...$step->escalation_levels, ...$reached->pluck('level')->all()];
            $recipient = match ($rule->recipient) {
                'responsible' => $step->delegated_to ?? $step->role_code,
                'superior' => $this->directory->superior($step->role_code) ?? Directory::MANAGEMENT,
                'management' => Directory::MANAGEMENT,
                default => (string) $rule->recipient_function,
            };
            $this->recorder->notify([$recipient], $state->run, "{$rule->text}: «{$step->title}» ({$state->subject()}, Frist ".Dates::display($state->dueOn($step)).", zuständig {$this->directory->name($step->role_code)}).");
            $this->outbox->put('flow.step.escalated', ['run_id' => $state->run->id, 'step' => $step->code, 'level' => $rule->level]);
            if ($rule->level >= 3) {
                $this->recorder->journal($state->run, 'escalation', "Stufe {$rule->level}, {$rule->text}: «{$step->title}» an {$this->directory->name($recipient)}.");
            }
        }
    }

    private function finish(RunState $state): void
    {
        $run = $state->run;
        $run->status = 'completed';
        $run->completed_on = Today::date();
        $this->recorder->journal($run, 'completion', 'Ablauf abgeschlossen.');
        $this->outbox->put('flow.run.completed', ['run_id' => $run->id, 'template' => $run->template_code]);
        $this->recorder->notify(RunStarter::INFORMED, $run, "Ablauf «{$run->title}» für {$state->subject()} abgeschlossen.");
        foreach ($this->catalog->withTrigger('run_completed') as [$template, $trigger]) {
            if (($trigger['template'] ?? null) !== $run->template_code) {
                continue;
            }
            $context = [...$template->defaults(), ...$this->shared($template->fields(), $run->context), 'stichtag' => Dates::add($run->reference_on, (int) ($trigger['offset_days'] ?? 0))];
            $this->startTriggered($template, $context, "Abschluss von {$run->number} «{$run->title}»", "completed|{$template->code}|{$run->id}", ['site_code' => $run->site_code]);
        }
        $this->again = true;
    }

    /**
     * Ablauf aus einem Auslöser starten; ein doppelter Start wird protokolliert statt ausgeführt.
     *
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $attributes
     */
    public function startTriggered(ReleasedTemplate $template, array $context, string $source, ?string $key = null, array $attributes = []): ?RunState
    {
        $startKey = RunStarter::startKey($template->code, $context);
        $existing = ($key === null ? null : $this->starter->existing($key)) ?? $this->starter->existing($startKey);
        if ($existing !== null) {
            $this->recorder->trigger($source, $template->code, $existing, 'duplicate', "Bereits als {$existing->number} gestartet, nicht erneut gestartet.");

            return null;
        }
        $state = $this->starter->create($template, $context, ['trigger_source' => $source, ...$attributes]);
        $this->starter->remember($startKey, $state->run);
        if ($key !== null) {
            $this->starter->remember($key, $state->run);
        }
        $this->recorder->journal($state->run, 'start', "Automatisch gestartet: {$source}.");
        $this->recorder->trigger($source, $template->code, $state->run, 'started', "{$state->run->number} für {$state->subject()}");
        $this->again = true;

        return $state;
    }

    /**
     * Startwerte, die beide Abläufe kennen.
     *
     * @param  list<array<string, mixed>>  $fields
     * @param  array<array-key, mixed>  $context
     * @return array<string, mixed>
     */
    private function shared(array $fields, array $context): array
    {
        $shared = [];
        foreach ($fields as $field) {
            $key = Expression::text($field['key'] ?? '');
            if (Expression::text($context[$key] ?? '') !== '') {
                $shared[$key] = $context[$key];
            }
        }

        return $shared;
    }

    public static function decisionLabel(string $value): string
    {
        return ['approved' => 'genehmigt', 'rejected' => 'abgelehnt'][$value] ?? $value;
    }
}
