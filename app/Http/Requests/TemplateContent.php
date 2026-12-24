<?php

namespace App\Http\Requests;

use App\Engine\Expression;
use App\Engine\StepType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Inhalt einer Vorlage auf Form und Grössen prüfen und auf die bekannten Angaben beschränken. Ob er fachlich stimmt
 * (Kreise, Platzhalter, Quellen), prüft App\Templates\TemplateChecker: Ein Entwurf darf unfertig sein.
 */
final class TemplateContent
{
    /**
     * @param  array<array-key, mixed>  $input
     * @return array<string, mixed>
     */
    public static function validate(array $input): array
    {
        $code = ['string', 'max:60', 'regex:/^[A-Za-z][A-Za-z0-9_-]*$/'];
        $functions = ['array', 'max:40'];
        $function = ['string', 'max:20'];
        $offset = ['integer', 'between:-1500,1500'];
        $data = Validator::make($input, [
            'reference_date_label' => ['required', 'string', 'max:80'],
            'process_owners' => ['present', ...$functions], 'process_owners.*' => $function,
            'fields' => ['present', 'array', 'max:30'],
            ...self::fields('fields', ['distinct']),
            'steps' => ['present', 'array', 'max:150'],
            'steps.*.code' => ['required', ...$code, 'distinct'],
            'steps.*.title' => ['required', 'string', 'max:200'],
            'steps.*.type' => ['required', Rule::enum(StepType::class)],
            'steps.*.role' => ['required', ...$function],
            'steps.*.offset_days' => ['required', ...$offset],
            'steps.*.deadline_type' => ['required', 'in:statutory,internal,recommendation'],
            'steps.*.predecessors' => ['present', 'array', 'max:50'], 'steps.*.predecessors.*' => $code,
            'steps.*.informed' => ['present', ...$functions], 'steps.*.informed.*' => $function,
            'steps.*.operation' => ['nullable', 'string', 'max:100'],
            'steps.*.parameters' => ['present', 'array', 'max:30'], 'steps.*.parameters.*' => ['nullable', 'string', 'max:500'],
            'steps.*.automatic' => ['required', 'boolean'],
            'steps.*.condition' => ['nullable', 'array:field,op,value'],
            'steps.*.condition.field' => ['required_with:steps.*.condition', 'string', 'max:100'],
            'steps.*.condition.op' => ['required_with:steps.*.condition', Rule::in(Expression::OPERATORS)],
            'steps.*.condition.value' => ['nullable', 'string', 'max:300'],
            'steps.*.responsibility_number' => ['nullable', 'string', 'max:20'],
            'steps.*.source' => ['nullable', 'string', 'max:500'],
            'steps.*.checked_version' => ['nullable', 'string', 'max:80'],
            'steps.*.options' => ['present', 'array', 'max:20'], 'steps.*.options.*' => ['string', 'max:120'],
            // doppelte Platzhalter eines Formulars meldet TemplateChecker; «distinct» vergliche über alle Schritte
            'steps.*.form_fields' => ['nullable', 'array', 'max:30'], ...self::fields('steps.*.form_fields', []),
            'steps.*.sub_template' => ['nullable', 'string', 'max:60'],
            'steps.*.sub_offset_days' => ['required', ...$offset],
            'steps.*.approval_roles' => ['present', ...$functions], 'steps.*.approval_roles.*' => $function,
            'steps.*.approval_quorum' => ['nullable', 'in:all,majority,1,2,3'],
            'triggers' => ['present', 'array', 'max:20'],
            'triggers.*.type' => ['required', 'in:module_event,planner_date,run_completed'],
            'triggers.*.module_event' => ['required_if:triggers.*.type,module_event', 'string', 'max:100'],
            'triggers.*.series_key' => ['required_if:triggers.*.type,planner_date', 'string', 'max:60'],
            'triggers.*.template' => ['required_if:triggers.*.type,run_completed', 'string', 'max:60'],
            'triggers.*.label' => ['nullable', 'string', 'max:200'],
            'triggers.*.offset_days' => ['required', ...$offset],
        ], [], ['reference_date_label' => 'Bezeichnung des Stichtags', 'fields.*.key' => 'Platzhalter', 'fields.*.label' => 'Bezeichnung', 'steps.*.title' => 'Bezeichnung des Schritts', 'steps.*.role' => 'verantwortliche Funktion', 'steps.*.offset_days' => 'Frist', 'steps.*.code' => 'Kürzel', 'steps.*.form_fields.*.key' => 'Platzhalter', 'steps.*.form_fields.*.label' => 'Bezeichnung'])->validate();
        foreach ($data['steps'] as &$step) {
            $step['source'] = trim((string) ($step['source'] ?? ''));
            $step['form_fields'] = array_values($step['form_fields'] ?? []);
            $step['offset_days'] = (int) $step['offset_days'];
            $step['sub_offset_days'] = (int) $step['sub_offset_days'];
            $step['parameters'] = array_map(fn (?string $v): string => $v ?? '', $step['parameters']);
        }
        unset($step);
        $data['steps'] = array_values($data['steps']);
        $data['fields'] = array_values($data['fields']);
        $data['triggers'] = array_values($data['triggers']);

        return $data;
    }

    /**
     * Regeln für eine Liste von Feldern: Startangaben oder Formular.
     *
     * @param  list<string>  $key  weitere Regeln für den Platzhalter
     * @return array<string, list<string>>
     */
    private static function fields(string $list, array $key): array
    {
        return [
            "{$list}.*.key" => ['required', 'string', 'max:40', 'regex:/^[a-z][A-Za-z0-9_]*$/', ...$key],
            "{$list}.*.label" => ['required', 'string', 'max:80'],
            "{$list}.*.type" => ['required', 'in:text,number,date,choice'],
            "{$list}.*.options" => ['present', 'array', 'max:50'], "{$list}.*.options.*" => ['string', 'max:120'],
            "{$list}.*.required" => ['required', 'boolean'],
        ];
    }
}
