import type { FormField } from '@/components/form-dialog';
import type { TemplateField } from '@/types/flow';

/** Eingabefeld zu einem Startfeld einer Vorlage. */
export function startField(
    field: TemplateField,
    always: string[] = ['person', 'stichtag'],
): FormField {
    return {
        name: field.key,
        label: field.label,
        required: field.required || always.includes(field.key),
        type:
            field.type === 'choice'
                ? 'select'
                : field.type === 'number'
                  ? 'number'
                  : field.type === 'date'
                    ? 'date'
                    : 'text',
        options: field.options.map((o) => ({ value: o, label: o })),
    };
}
