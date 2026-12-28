<?php

namespace App\Engine;

use App\Models\Run;
use App\Models\RunStep;
use App\Models\TemplateVersion;
use App\Support\Dates;
use Illuminate\Support\Collection;

/** Ablauf mit seinen Schritten im Speicher; der Motor rechnet darauf und speichert am Schluss die Änderungen. */
final class RunState
{
    public const DONE = ['done', 'skipped'];

    public const CLOSED = ['done', 'skipped', 'cancelled'];

    /** @var list<array<string, mixed>>|null */
    private ?array $fields = null;

    /** @param  Collection<string, RunStep>  $steps  nach Reihenfolge, Schlüssel = Kürzel */
    public function __construct(public readonly Run $run, public Collection $steps) {}

    public static function load(Run $run): self
    {
        return new self($run, RunStep::query()->where('run_id', $run->id)->orderBy('position')->get()->keyBy('code'));
    }

    /**
     * @param  iterable<Run>  $runs
     * @return list<self>
     */
    public static function loadMany(iterable $runs): array
    {
        $runs = collect($runs);
        $steps = RunStep::query()->whereIn('run_id', $runs->pluck('id'))->orderBy('position')->get()->groupBy('run_id');

        return array_values($runs->map(fn (Run $run): self => new self($run, collect($steps->get($run->id, []))->keyBy('code')))->all());
    }

    public function step(string $code): ?RunStep
    {
        return $this->steps->get($code);
    }

    public function dueOn(RunStep $step): string
    {
        return Dates::add($this->run->reference_on, $step->offset_days);
    }

    public function subject(): string
    {
        return Expression::text($this->run->context['person'] ?? '');
    }

    public function expression(): Expression
    {
        return new Expression($this->run->context, $this->run->reference_on, $this->steps->map(fn (RunStep $s): ?array => $s->result)->all());
    }

    /** @return array<string, string> */
    public function titles(): array
    {
        return $this->steps->map(fn (RunStep $s): string => $s->title)->all();
    }

    /** @return array<string, string> Bezeichnung je Startangabe aus der Fassung des Ablaufs */
    public function fieldLabels(): array
    {
        return array_column($this->fields(), 'label', 'key');
    }

    /** @return list<array<string, mixed>> Startfelder aus der Fassung des Ablaufs */
    public function fields(): array
    {
        return $this->fields ??= array_values(TemplateVersion::query()->where('template_id', $this->run->template_id)->where('version_number', $this->run->template_version)->first()->content['fields'] ?? []);
    }

    public function isActive(): bool
    {
        return in_array($this->run->status, ['running', 'paused'], true);
    }

    public function save(): void
    {
        foreach ($this->steps as $step) {
            if ($step->isDirty() || ! $step->exists) {
                $step->save();
            }
        }
        if ($this->run->isDirty()) {
            $this->run->save();
        }
    }
}
