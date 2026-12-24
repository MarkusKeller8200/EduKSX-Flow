import type { FormField } from '@/components/form-dialog';
import type { SiteChoice } from '@/types/flow';

/** Auswahl des Schulhauses; wer einem Schulhaus zugeteilt ist, wählt nicht «Ganze Schule». */
export function siteField(sites: SiteChoice): FormField {
    return {
        name: 'site',
        label: 'Schulhaus',
        type: 'select',
        required: sites.required,
        placeholder: sites.required ? undefined : 'Ganze Schule',
        options: sites.options.map((s) => ({ value: s.code, label: s.name })),
        hint: 'Bestimmt, welche Konten den Ablauf und seine Aufgaben sehen.',
    };
}
