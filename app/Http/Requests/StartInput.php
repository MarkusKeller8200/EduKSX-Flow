<?php

namespace App\Http\Requests;

use App\Engine\Expression;
use App\Templates\ReleasedTemplate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Startwerte nach den Startfeldern der Vorlage prüfen; Unbekanntes fällt weg. */
final class StartInput
{
    /**
     * @param  array<array-key, mixed>  $input
     * @return array<string, mixed>
     */
    public static function validate(ReleasedTemplate $template, array $input): array
    {
        return self::check($template->fields(), $input);
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $fields
     * @param  array<array-key, mixed>  $input
     * @param  list<string>  $always  Pflicht, auch wenn die Vorlage es nicht sagt
     * @return array<string, mixed>
     */
    public static function check(array $fields, array $input, array $always = ['person', 'stichtag']): array
    {
        $rules = [];
        $labels = [];
        foreach ($fields as $field) {
            $key = Expression::text($field['key'] ?? '');
            $required = (bool) ($field['required'] ?? false) || in_array($key, $always, true);
            $rules[$key] = [$required ? 'required' : 'nullable', ...match ($field['type'] ?? 'text') {
                'date' => ['date_format:Y-m-d', 'after:1999-12-31', 'before:2100-01-01'],
                'number' => ['numeric', 'between:-999999999,999999999'],
                'choice' => [Rule::in(array_map(Expression::text(...), $field['options'] ?? []))],
                default => ['string', 'max:200'],
            }];
            $labels[$key] = Expression::text($field['label'] ?? $key);
        }
        $values = Validator::make(array_intersect_key($input, $rules), $rules, [], $labels)->validate();

        return array_map(fn (mixed $v): mixed => $v ?? '', $values);
    }
}
