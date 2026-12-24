<?php

namespace App\Engine;

use App\Models\Run;
use App\Models\RunStep;
use App\Models\TriggerKey;
use App\Support\Organization;
use App\Support\Today;
use App\Templates\ReleasedTemplate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Legt Abläufe an: Kopie der freigegebenen Fassung, eigene Nummer, Schutz vor doppeltem Start. */
final class RunStarter
{
    /** @var list<string> Funktionen, die über Start und Abschluss informiert werden */
    public const INFORMED = ['SV', 'SL'];

    public function __construct(private readonly Recorder $recorder) {}

    /**
     * @param  array<string, mixed>  $context  Startwerte einschliesslich «stichtag»
     * @param  array<string, mixed>  $attributes  weitere Angaben des Ablaufs (Auslöser, Hauptablauf)
     */
    public function create(ReleasedTemplate $template, array $context, array $attributes = [], bool $silent = false): RunState
    {
        $run = Cache::lock('flow-run-number:'.Organization::id(), 10)->block(5, fn (): Run => Run::query()->create([
            'number' => self::nextNumber(),
            'template_id' => $template->id,
            'template_code' => $template->code,
            'template_version' => $template->version,
            'title' => $template->title,
            'reference_date_label' => $template->referenceDateLabel(),
            'reference_on' => Expression::text($context['stichtag'] ?? ''),
            'context' => $context,
            'status' => 'running',
            'started_on' => Today::date(),
            'process_owners' => $template->processOwners(),
            ...$attributes,
        ]));
        $steps = [];
        foreach ($template->steps() as $position => $step) {
            $steps[Expression::text($step['code'])] = RunStep::query()->create(['run_id' => $run->id, 'position' => $position + 1, ...self::stepAttributes($step)]);
        }
        $state = new RunState($run, collect($steps));
        if (! $silent) {
            $this->recorder->notify(self::INFORMED, $run, "Ablauf «{$run->title}» für {$state->subject()} gestartet (Version {$run->template_version}).");
        }

        return $state;
    }

    /**
     * Schritt einer Vorlage in die Spalten eines laufenden Schritts übersetzen.
     *
     * @param  array<string, mixed>  $step
     * @return array<string, mixed>
     */
    public static function stepAttributes(array $step): array
    {
        return [
            'code' => $step['code'], 'title' => $step['title'], 'role_code' => $step['role'], 'offset_days' => (int) $step['offset_days'],
            'predecessors' => $step['predecessors'] ?? [], 'informed' => $step['informed'] ?? [], 'step_type' => $step['type'], 'deadline_type' => $step['deadline_type'] ?? 'internal',
            'options' => $step['options'] ?? [], 'form_fields' => ($step['form_fields'] ?? []) === [] ? null : $step['form_fields'], 'operation_key' => $step['operation'] ?? null, 'parameter_template' => $step['parameters'] ?? [], 'is_automatic' => (bool) ($step['automatic'] ?? false),
            'condition' => $step['condition'] ?? null, 'responsibility_number' => $step['responsibility_number'] ?? null, 'source_text' => (string) ($step['source'] ?? ''),
            'sub_template_code' => $step['sub_template'] ?? null, 'sub_offset_days' => (int) ($step['sub_offset_days'] ?? 0),
            'approval_roles' => $step['approval_roles'] ?? [], 'approval_quorum' => $step['approval_quorum'] ?? null,
            'status' => 'waiting', 'escalation_levels' => [], 'is_branch_skipped' => false, 'is_added' => false, 'is_forced' => false, 'is_manual_only' => false, 'competence_checked' => false,
        ];
    }

    /**
     * Schlüssel gegen doppelten Start: gleiche Vorlage, gleiche Bezeichnung, gleicher Stichtag.
     *
     * @param  array<string, mixed>  $context
     */
    public static function startKey(string $templateCode, array $context): string
    {
        // Bezeichnung nur als Prüfwert: sie kann ein Name sein und gehört nicht in einen zweiten Datenbestand
        return "start|{$templateCode}|".hash('sha256', Expression::text($context['person'] ?? '')).'|'.Expression::text($context['stichtag'] ?? '');
    }

    /** Start von Hand im Journal festhalten. */
    public function journal(Run $run, ActingAs $by): void
    {
        $this->recorder->journal($run, 'start', "Von Hand gestartet (Version {$run->template_version}).", null, $by);
    }

    public function remember(string $key, Run $run): void
    {
        DB::table((new TriggerKey)->getTable())->updateOrInsert(['organization_id' => Organization::id(), 'trigger_key' => $key], ['run_id' => $run->id]);
    }

    /** Ablauf zu einem Schlüssel, sofern er nicht abgebrochen wurde. */
    public function existing(string $key): ?Run
    {
        $id = TriggerKey::query()->where('trigger_key', $key)->value('run_id');

        return is_string($id) ? Run::query()->where('status', '!=', 'cancelled')->find($id) : null;
    }

    public function isKnown(string $key): bool
    {
        return TriggerKey::query()->where('trigger_key', $key)->exists();
    }

    private static function nextNumber(): string
    {
        $highest = Run::query()->pluck('number')->map(fn (string $n): int => (int) substr($n, 1))->max() ?? 0;

        return 'L'.str_pad((string) ($highest + 1), 4, '0', STR_PAD_LEFT);
    }
}
