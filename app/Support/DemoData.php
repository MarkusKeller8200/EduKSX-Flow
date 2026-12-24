<?php

namespace App\Support;

use App\Engine\ActingAs;
use App\Engine\Directory;
use App\Engine\Engine;
use App\Engine\RunStarter;
use App\Engine\RunState;
use App\Engine\StepType;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Substitution;
use App\Templates\TemplateCatalog;

/** Beispielabläufe aus database/data/demo.json: erfundene Personen, zum Ausprobieren und für Bildschirmfotos. */
final class DemoData
{
    public function __construct(private readonly Engine $engine, private readonly RunStarter $starter, private readonly TemplateCatalog $catalog, private readonly Directory $directory) {}

    public function install(): int
    {
        if (Run::query()->exists()) {
            return 0;
        }
        $data = BaseData::read('demo');
        $today = Today::date();
        foreach ($data['substitutions'] as $s) {
            Substitution::query()->create(['function_code' => $s['function_code'], 'substitute_code' => $s['substitute_code'], 'valid_from' => Dates::add($today, $s['from_days']), 'valid_until' => Dates::add($today, $s['until_days']), 'reason' => $s['reason']]);
        }
        $this->directory->flush();
        $count = 0;
        foreach ($data['runs'] as $demo) {
            $template = $this->catalog->find($demo['template']);
            if ($template === null) {
                continue;
            }
            $context = [...$template->defaults(), ...$demo['context'], 'stichtag' => Dates::add($today, $demo['days_to_reference'])];
            $run = $this->engine->apply(function () use ($template, $context): Run {
                $run = $this->starter->create($template, $context)->run;
                $this->starter->journal($run, new ActingAs('SV', 'Beispieldaten'));

                return $run;
            });
            foreach ($demo['done'] as $code) {
                $this->complete($run, $code);
            }
            $count++;
        }

        return $count;
    }

    private function complete(Run $run, string $code): void
    {
        $this->engine->apply(function () use ($run, $code): void {
            $state = RunState::load(Run::query()->findOrFail($run->id));
            $step = $state->step($code);
            if ($step === null) {
                return;
            }
            $by = new ActingAs($step->role_code, $this->directory->name($step->role_code));
            if (in_array($step->status, ['ready', 'scheduled'], true)) {
                $this->engine->execute($state, $step, $by, $this->input($step));
            }
            // Vorgänge mit späterer Rückmeldung gelten im Beispiel als beantwortet
            if ($step->status === 'running' && $step->step_type === StepType::Call->value) {
                $this->engine->callback($state, $step, [], $by);
            }
            $state->save();
        });
    }

    /** @return array<string, string> */
    private function input(RunStep $step): array
    {
        return match (StepType::from($step->step_type)) {
            StepType::Approval => ['decision' => 'approved'],
            StepType::Decision => ['choice' => (string) ($step->options[0] ?? '')],
            StepType::Evidence => ['evidence' => 'Ablage GEVER, Beispiel'],
            StepType::Appointment => ['date' => Today::date(), 'location' => 'Schulverwaltung'],
            default => [],
        };
    }
}
