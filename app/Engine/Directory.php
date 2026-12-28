<?php

namespace App\Engine;

use App\Models\CatalogEntry;
use App\Models\EscalationRule;
use App\Models\FlowFunction;
use App\Models\FlowModule;
use App\Models\ModuleOperation;
use App\Models\ResponsibilityTask;
use App\Models\Substitution;
use App\Support\Today;
use Illuminate\Support\Collection;

/** Stammdaten für den Ablauf-Motor, je Anfrage bzw. Lauf einmal gelesen. Nach einer Änderung: flush(). */
final class Directory
{
    /** Leitung: letzte Stufe, wenn eine Funktion keine vorgesetzte Stelle hat. */
    public const MANAGEMENT = 'SPr';

    public const DEFAULT_OWNERS = ['SV', 'SL', 'SPr'];

    /** @var array<string, mixed> */
    private array $cache = [];

    public function flush(): void
    {
        $this->cache = [];
    }

    /** @return Collection<string, FlowFunction> */
    public function functions(): Collection
    {
        return $this->cache['functions'] ??= FlowFunction::query()->orderBy('position')->get()->keyBy('code');
    }

    public function name(?string $code): string
    {
        return $code === null ? '–' : ($this->functions()->get($code)->name ?? $code);
    }

    /** @param  iterable<string>  $codes */
    public function names(iterable $codes): string
    {
        return collect($codes)->map(fn (string $c): string => $this->name($c))->implode(', ');
    }

    /** @return Collection<string, CatalogEntry> alle Schulhäuser, auch inaktive */
    public function sites(): Collection
    {
        return $this->cache['sites'] ??= CatalogEntry::query()->where('catalog', 'site')->orderBy('position')->get()->keyBy('code');
    }

    public function siteName(?string $code): string
    {
        return $code === null ? 'Ganze Schule' : ($this->sites()->get($code)->name ?? $code);
    }

    public function superior(string $code): ?string
    {
        return $this->functions()->get($code)?->superior_code;
    }

    public function isExternal(string $code): bool
    {
        return (bool) $this->functions()->get($code)?->is_external;
    }

    public function responsibility(?string $number): ?ResponsibilityTask
    {
        if ($number === null || $number === '') {
            return null;
        }
        /** @var Collection<string, ResponsibilityTask> $all */
        $all = $this->cache['responsibilities'] ??= ResponsibilityTask::query()->get()->keyBy('number');

        return $all->get($number);
    }

    /** @return Collection<string, ModuleOperation> */
    public function operations(): Collection
    {
        return $this->cache['operations'] ??= ModuleOperation::query()->orderBy('operation_key')->get()->keyBy('operation_key');
    }

    public function operation(?string $key): ?ModuleOperation
    {
        return $key === null ? null : $this->operations()->get($key);
    }

    public function module(string $id): ?FlowModule
    {
        /** @var Collection<string, FlowModule> $all */
        $all = $this->cache['modules'] ??= FlowModule::query()->get()->keyBy('id');

        return $all->get($id);
    }

    /** @return Collection<int, EscalationRule> aktive Stufen, aufsteigend */
    public function escalationRules(string $deadlineType): Collection
    {
        /** @var Collection<int, EscalationRule> $all */
        $all = $this->cache['escalation'] ??= EscalationRule::query()->where('is_active', true)->orderBy('level')->get();

        return $all->where('deadline_type', $deadlineType)->values();
    }

    /** @return list<string> Funktionen, die heute für diese handeln */
    public function substitutesOf(string $code): array
    {
        return array_values($this->currentSubstitutions()->where('function_code', $code)->pluck('substitute_code')->all());
    }

    public function substitutes(string $substitute, string $for): bool
    {
        return in_array($substitute, $this->substitutesOf($for), true);
    }

    /** @return Collection<int, Substitution> */
    private function currentSubstitutions(): Collection
    {
        $today = Today::date();

        return $this->cache['substitutions:'.$today] ??= Substitution::query()->where('valid_from', '<=', $today)->where('valid_until', '>=', $today)->get();
    }
}
