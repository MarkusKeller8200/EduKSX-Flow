<?php

namespace App\Actions;

use App\Access\ActiveFunction;
use App\Access\Permissions;
use App\Access\Sites;
use App\Engine\ActingAs;
use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\EngineError;
use App\Engine\Expression;
use App\Engine\Interventions;
use App\Engine\RunStarter;
use App\Engine\RunState;
use App\Engine\StepType;
use App\Http\Requests\StartInput;
use App\Models\Run;
use App\Models\RunStep;
use App\Templates\ReleasedTemplate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Befehle an Abläufe und Schritte, gemeinsam für Oberfläche und API: Berechtigung, Angaben prüfen, Motor laufen lassen. */
final class RunCommands
{
    public const RUN_ACTIONS = ['pause', 'resume', 'cancel', 'reference-date', 'context', 'site', 'steps'];

    public const STEP_ACTIONS = ['completion', 'trigger', 'confirmation', 'retry', 'delegation', 'revoke-delegation', 'skip', 'role', 'reopen'];

    public function __construct(
        private readonly Engine $engine,
        private readonly RunStarter $starter,
        private readonly Interventions $interventions,
        private readonly Permissions $permissions,
        private readonly ActiveFunction $function,
        private readonly Directory $directory,
        private readonly Sites $sites,
    ) {}

    /** @param  array<string, mixed>  $context */
    public function start(ReleasedTemplate $template, array $context, bool $evenIfDuplicate = false, mixed $site = null): Run
    {
        $this->permissions->authorize('runs.start');
        $site = $this->sites->check($site);

        return $this->engine->apply(function () use ($template, $context, $evenIfDuplicate, $site): Run {
            $existing = $this->starter->existing(RunStarter::startKey($template->code, $context));
            if ($existing !== null && ! $evenIfDuplicate) {
                throw new EngineError("Für diese Bezeichnung und diesen Stichtag gibt es schon den Ablauf {$existing->number}. Bitte bestätigen, wenn Sie trotzdem einen weiteren starten wollen.");
            }

            return $this->launch($template, $context, $site);
        });
    }

    /**
     * Sammelstart (FLW-F-44): ein Ablauf je Eintrag, alle oder keiner. Fehler stehen beim Eintrag («entries.2.pensum»).
     *
     * @param  list<array{context: array<array-key, mixed>, confirm_duplicate: bool}>  $entries
     * @return list<Run>
     */
    public function startMany(ReleasedTemplate $template, array $entries, mixed $site = null): array
    {
        $this->permissions->authorize('runs.start');
        $site = $this->sites->check($site);
        $contexts = $this->contexts($template, $entries);

        return $this->engine->apply(function () use ($template, $entries, $contexts, $site): array {
            $errors = [];
            foreach ($contexts as $i => $context) {
                $existing = $entries[$i]['confirm_duplicate'] ? null : $this->starter->existing(RunStarter::startKey($template->code, $context));
                if ($existing !== null) {
                    $errors["entries.{$i}.person"] = "Diesen Ablauf gibt es schon ({$existing->number}). Bitte bestätigen oder den Eintrag entfernen.";
                }
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            return array_map(fn (array $context): Run => $this->launch($template, $context, $site), $contexts);
        });
    }

    /**
     * Angaben aller Einträge prüfen, damit alle Fehler auf einmal sichtbar sind.
     *
     * @param  list<array{context: array<array-key, mixed>, confirm_duplicate: bool}>  $entries
     * @return list<array<string, mixed>>
     */
    private function contexts(ReleasedTemplate $template, array $entries): array
    {
        $contexts = $errors = $seen = [];
        foreach ($entries as $i => $entry) {
            try {
                $contexts[] = $context = StartInput::validate($template, $entry['context']);
                $key = RunStarter::startKey($template->code, $context);
                if (isset($seen[$key])) {
                    $errors["entries.{$i}.person"] = 'Dieser Eintrag steht schon weiter oben, mit gleichem Stichtag.';
                }
                $seen[$key] = true;
            } catch (ValidationException $e) {
                foreach ($e->errors() as $field => $messages) {
                    $errors["entries.{$i}.{$field}"] = $messages;
                }
            }
        }

        return $errors === [] ? $contexts : throw ValidationException::withMessages($errors);
    }

    /** @param  array<string, mixed>  $context */
    private function launch(ReleasedTemplate $template, array $context, ?string $site): Run
    {
        $run = $this->starter->create($template, $context, ['site_code' => $site])->run;
        $this->starter->remember(RunStarter::startKey($template->code, $context), $run);
        $this->starter->journal($run, $this->function->actingAs());

        return $run;
    }

    /** @param  array<array-key, mixed>  $input */
    public function run(Run $run, string $action, array $input): void
    {
        if (! $this->permissions->mayIntervene($run)) {
            throw new AuthorizationException('Eingreifen dürfen nur die Prozessverantwortlichen dieses Ablaufs.');
        }
        $data = $this->validate($input, ['reason' => ['required', 'string', 'min:3', 'max:500'], ...match ($action) {
            'reference-date' => ['reference_on' => ['required', 'date_format:Y-m-d', 'after:1999-12-31', 'before:2100-01-01']],
            'context' => ['context' => ['required', 'array']],
            'steps' => [
                'title' => ['required', 'string', 'max:200'],
                'type' => ['required', Rule::in(array_map(fn (StepType $t): string => $t->value, Interventions::ADDABLE))],
                'role' => ['required', $this->activeFunction()],
                'due_on' => ['required', 'date_format:Y-m-d'],
                'after' => ['nullable', 'string', 'max:60'],
            ],
            default => [],
        }]);
        $reason = $data['reason'];
        $by = $this->function->actingAs();
        $context = $action === 'context' ? (array) $input['context'] : [];
        $site = $action === 'site' ? $this->sites->check($input['site'] ?? null) : null;
        $this->change($run, fn (RunState $state): mixed => match ($action) {
            'pause' => $this->interventions->pause($state, $reason, $by),
            'resume' => $this->interventions->resume($state, $reason, $by),
            'cancel' => $this->interventions->cancel($state, $reason, $by),
            'reference-date' => $this->interventions->moveReferenceDate($state, $data['reference_on'], $reason, $by),
            'context' => $this->correct($state, $context, $reason, $by),
            'site' => $this->interventions->changeSite($state, $site, $reason, $by),
            'steps' => $this->interventions->addStep($state, ['title' => $data['title'], 'type' => $data['type'], 'role' => $data['role'], 'due_on' => $data['due_on'], 'after' => ($data['after'] ?? '') === '' ? null : $data['after']], $reason, $by),
            default => throw new EngineError('Diesen Eingriff gibt es nicht.'),
        });
    }

    /**
     * Eingaben zu den Feldern einer Vorlage prüfen; Fehler tragen den Namen der Gruppe, z. B. «form.betrag».
     *
     * @param  array<array-key, array<string, mixed>>  $fields
     * @param  array<array-key, mixed>  $input
     * @param  list<string>  $always
     * @return array<string, mixed>
     */
    private function values(string $group, array $fields, array $input, array $always): array
    {
        try {
            return StartInput::check($fields, $input, $always);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(Arr::mapWithKeys($e->errors(), fn (array $messages, string $key): array => ["{$group}.{$key}" => $messages]));
        }
    }

    /** @param  array<array-key, mixed>  $input  nur die geänderten Angaben oder alle */
    private function correct(RunState $state, array $input, string $reason, ActingAs $by): void
    {
        $context = $this->values('context', $state->fields(), [...$state->run->context, ...$input, 'stichtag' => $state->run->reference_on], ['person', 'stichtag']);
        $this->interventions->correct($state, $context, $reason, $by);
        $this->starter->remember(RunStarter::startKey($state->run->template_code, $state->run->context), $state->run);
    }

    /** @param  array<array-key, mixed>  $input */
    public function step(Run $run, string $code, string $action, array $input): void
    {
        $this->change($run, function (RunState $state) use ($code, $action, $input): void {
            $step = $state->step($code) ?? throw new EngineError('Den Schritt gibt es in diesem Ablauf nicht.');
            if (in_array($action, ['skip', 'role', 'reopen'], true)) {
                $this->intervene($state, $step, $action, $input);

                return;
            }
            if ($state->run->status !== 'running') {
                throw new EngineError('Der Ablauf ist pausiert oder beendet.');
            }
            match ($action) {
                'completion' => $this->complete($state, $step, $input),
                'trigger' => $this->trigger($state, $step),
                'confirmation' => $this->confirm($state, $step, $input),
                'retry' => $this->retry($state, $step),
                'delegation' => $this->delegate($state, $step, $input),
                'revoke-delegation' => $this->interventions->revokeDelegation($state, $step, $this->asResponsible($step)),
                default => throw new EngineError('Diese Aktion gibt es nicht.'),
            };
        });
    }

    /** @param  array<array-key, mixed>  $input */
    private function complete(RunState $state, RunStep $step, array $input): void
    {
        $by = $this->responsible($step);
        if ($step->status !== 'ready') {
            throw new EngineError('Dieser Schritt ist nicht (mehr) zu erledigen. Bitte die Seite neu laden.');
        }
        $type = StepType::from($step->step_type);
        if ($type === StepType::Form) {
            $values = $this->values('form', $step->form_fields ?? [], is_array($input['form'] ?? null) ? $input['form'] : [], []);
            $this->engine->execute($state, $step, $by, array_filter(array_map(Expression::text(...), $values), fn (string $v): bool => $v !== ''));

            return;
        }
        $data = $this->validate($input, match ($type) {
            StepType::Approval => ['decision' => ['required', 'in:approved,rejected'], 'reason' => ['nullable', 'required_if:decision,rejected', 'string', 'max:1000']],
            StepType::Decision => ['choice' => ['required', Rule::in($step->options)]],
            StepType::Evidence => ['evidence' => ['required', 'string', 'max:500']],
            StepType::Appointment => ['date' => ['required', 'date_format:Y-m-d'], 'location' => ['nullable', 'string', 'max:200']],
            default => [],
        });
        $this->engine->execute($state, $step, $by, array_filter($data, fn (string $v): bool => $v !== ''));
    }

    private function trigger(RunState $state, RunStep $step): void
    {
        $by = $this->responsible($step);
        if ($step->status !== 'scheduled' || $step->step_type === StepType::Wait->value) {
            throw new EngineError('Dieser Schritt lässt sich jetzt nicht auslösen.');
        }
        $this->engine->execute($state, $step, $by);
    }

    /** @param  array<array-key, mixed>  $input */
    private function confirm(RunState $state, RunStep $step, array $input): void
    {
        $by = $this->responsible($step, $this->permissions->mayIntervene($state->run));
        $results = $this->directory->operation($step->operation_key)->results ?? [];
        $values = $this->validate(is_array($input['values'] ?? null) ? $input['values'] : [], array_fill_keys(array_filter($results, is_string(...)), ['nullable', 'string', 'max:500']));
        $this->engine->callback($state, $step, array_filter($values, fn (string $v): bool => $v !== ''), $by);
    }

    private function retry(RunState $state, RunStep $step): void
    {
        $this->engine->retry($state, $step, $this->responsible($step, $this->permissions->mayIntervene($state->run) || $this->function->code() === 'ICT'));
    }

    /** @param  array<array-key, mixed>  $input */
    private function delegate(RunState $state, RunStep $step, array $input): void
    {
        $by = $this->asResponsible($step);
        $data = $this->validate($input, ['to' => ['required', $this->activeFunction()], 'reason' => ['required', 'string', 'min:3', 'max:500']]);
        $this->interventions->delegate($state, $step, $data['to'], $data['reason'], $by);
    }

    /** @param  array<array-key, mixed>  $input */
    private function intervene(RunState $state, RunStep $step, string $action, array $input): void
    {
        if (! $this->permissions->mayIntervene($state->run)) {
            throw new AuthorizationException('Eingreifen dürfen nur die Prozessverantwortlichen dieses Ablaufs.');
        }
        $data = $this->validate($input, ['reason' => ['required', 'string', 'min:3', 'max:500'], ...($action === 'role' ? ['role' => ['required', $this->activeFunction()]] : [])]);
        $by = $this->function->actingAs();
        match ($action) {
            'skip' => $this->interventions->skip($state, $step, $data['reason'], $by),
            'role' => $this->interventions->changeRole($state, $step, $data['role'], $data['reason'], $by),
            default => $this->interventions->reopen($state, $step, $data['reason'], $by),
        };
    }

    /** @param  callable(RunState): mixed  $change */
    private function change(Run $run, callable $change): void
    {
        $this->engine->apply(function () use ($run, $change): void {
            // innerhalb der Sperre frisch laden: der Motor oder eine andere Person kann den Stand geändert haben
            $state = RunState::load(Run::query()->findOrFail($run->id));
            $change($state);
            $state->save();
        });
    }

    private function responsible(RunStep $step, bool $otherwise = false): ActingAs
    {
        $for = $this->permissions->actsFor($step);
        if ($for === null && ! $otherwise) {
            throw new AuthorizationException('Für diesen Schritt ist zuständig: '.$this->directory->names($this->engine->actors($step)).'.');
        }

        return $this->function->actingAs($for);
    }

    /** Wer delegiert, trägt die Verantwortung: die zuständige Funktion oder ihre Stellvertretung. */
    private function asResponsible(RunStep $step): ActingAs
    {
        $code = $this->function->code();
        if ($code === null || ! $this->permissions->allows('runs.start') || ($code !== $step->role_code && ! $this->directory->substitutes($code, $step->role_code))) {
            throw new AuthorizationException("Delegieren kann nur die zuständige Funktion ({$this->directory->name($step->role_code)}).");
        }

        return $this->function->actingAs($step->role_code);
    }

    private function activeFunction(): object
    {
        return Rule::in($this->directory->functions()->where('is_active', true)->keys()->all());
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @return array<string, string>
     */
    private function validate(array $input, array $rules): array
    {
        $labels = ['reason' => 'Begründung', 'reference_on' => 'Stichtag', 'title' => 'Bezeichnung', 'type' => 'Art', 'role' => 'Funktion', 'due_on' => 'Frist', 'to' => 'Funktion', 'decision' => 'Entscheid', 'choice' => 'Entscheidung', 'evidence' => 'Nachweis', 'date' => 'Datum', 'location' => 'Ort'];

        return array_map(fn (mixed $v): string => is_string($v) ? trim($v) : '', Validator::make($input, $rules, ['reason.required_if' => 'Eine Ablehnung braucht eine Begründung.'], $labels)->validate());
    }
}
