import { functionOptions } from '@/components/form-dialog';
import type {
    FormField,
    FormSpec,
    Option,
    Value,
    Values,
} from '@/components/form-dialog';
import type {
    FlowFunction,
    TemplateContent,
    TemplateField,
    TemplateStep,
    Trigger,
} from '@/types/flow';

/** Auswahllisten zum Bearbeiten einer Vorlage. */
export type EditorOptions = {
    functions: FlowFunction[];
    types: Option[];
    operations: {
        key: string;
        title: string;
        module: string;
        parameters: string[];
        results: string[];
    }[];
    responsibilities: {
        number: string;
        title: string;
        assignments: Record<string, string>;
    }[];
    templates: Record<string, string>;
    events: Record<string, string>;
    series: Record<string, string>;
    sources: { code: string; title: string; url: string | null }[];
    categories: Record<string, string>;
    protection: Record<string, string>;
};

export type EditContext = {
    code: string;
    lockVersion: number;
    content: TemplateContent;
    options: EditorOptions;
};

export const DEADLINE_OPTIONS: Option[] = [
    { value: 'internal', label: 'intern' },
    { value: 'statutory', label: 'gesetzlich' },
    { value: 'recommendation', label: 'Empfehlung' },
];

const FIELD_TYPES: Option[] = [
    { value: 'text', label: 'Text' },
    { value: 'number', label: 'Zahl' },
    { value: 'date', label: 'Datum' },
    { value: 'choice', label: 'Auswahl' },
];

const text = (value: Value | undefined): string =>
    typeof value === 'string' || typeof value === 'number' ? `${value}` : '';
const list = (value: Value | undefined): string[] =>
    Array.isArray(value) ? value : [];
const lines = (value: Value | undefined): string[] =>
    text(value)
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== '');
const whole = (value: Value | undefined): number | string =>
    /^-?\d+$/.test(text(value)) ? Number(text(value)) : text(value);

export const entries = (map: Record<string, string>): Option[] =>
    Object.entries(map).map(([value, label]) => ({ value, label }));

/** Ganze Vorlage mit geändertem Inhalt speichern. */
export function saveRequest(edit: EditContext, content: TemplateContent) {
    return {
        url: `/vorlagen/${edit.code}/inhalt`,
        data: { content, lock_version: edit.lockVersion },
    };
}

function contentForm(
    edit: EditContext,
    spec: Omit<FormSpec, 'url' | 'method' | 'submit' | 'payload'>,
    change: (values: Values) => Partial<TemplateContent>,
): FormSpec {
    return {
        ...spec,
        url: `/vorlagen/${edit.code}/inhalt`,
        method: 'put',
        submit: 'Speichern',
        payload: (values) =>
            saveRequest(edit, { ...edit.content, ...change(values) }).data,
    };
}

/** Neue oder geänderte Zeile an ihrem Platz einsetzen. */
function put<T>(rows: T[], index: number, row: T): T[] {
    return index < rows.length
        ? rows.map((r, i) => (i === index ? row : r))
        : [...rows, row];
}

export function stepForm(edit: EditContext, step: TemplateStep | null) {
    const { steps, fields } = edit.content;
    const { options } = edit;
    const index = step ? steps.indexOf(step) : steps.length;
    const others = steps
        .filter((s) => s !== step)
        .map((s) => ({
            value: s.code,
            label: `${steps.indexOf(s) + 1}. ${s.title}`,
        }));
    const isType =
        (...types: string[]) =>
        (v: Values) =>
            types.includes(text(v.type));
    const parametersOf = (v: Values) =>
        isType('call')(v)
            ? (options.operations.find((o) => o.key === v.operation)
                  ?.parameters ?? [])
            : [];
    const parameterNames = [
        ...new Set([
            ...options.operations.flatMap((o) => o.parameters),
            ...Object.keys(step?.parameters ?? {}),
        ]),
    ];
    const placeholders = [...fields.map((f) => `{${f.key}}`), '{stichtag-14}'];
    const conditionFields: Option[] = [
        ...fields.map((f) => ({ value: f.key, label: f.label })),
        ...steps
            .filter((s) => s !== step)
            .flatMap((s) => {
                if (s.type === 'form') {
                    return (s.form_fields ?? []).map((f) => ({
                        value: `${s.code}.${f.key}`,
                        label: `${f.label} aus «${s.title}»`,
                    }));
                }
                const results =
                    s.type === 'approval'
                        ? ['decision']
                        : s.type === 'decision'
                          ? ['choice']
                          : (options.operations.find(
                                (o) => o.key === s.operation,
                            )?.results ?? []);

                return results.map((r) => ({
                    value: `${s.code}.${r}`,
                    label: `${{ decision: 'Entscheid', choice: 'Wahl' }[r] ?? r} aus «${s.title}»`,
                }));
            }),
    ];
    const formFields: FormField[] = [
        { name: 'title', label: 'Bezeichnung', required: true },
        {
            name: 'type',
            label: 'Art',
            type: 'select',
            required: true,
            options: options.types,
            hint: 'Die Felder eines Formulars erfassen Sie danach unter «Angaben».',
        },
        {
            name: 'role',
            label: 'Verantwortliche Funktion',
            type: 'select',
            required: true,
            options: functionOptions(options.functions),
        },
        {
            name: 'offset_days',
            label: 'Frist in Tagen zum Stichtag',
            type: 'number',
            required: true,
            hint: 'Minus für Tage davor, z. B. -14.',
        },
        {
            name: 'deadline_type',
            label: 'Fristart',
            type: 'select',
            required: true,
            options: DEADLINE_OPTIONS,
        },
        {
            name: 'predecessors',
            label: 'Erst nach',
            type: 'multi',
            options: others,
        },
        {
            name: 'operation',
            label: 'Vorgang in einem anderen Modul',
            type: 'select',
            required: true,
            when: isType('call'),
            options: options.operations.map((o) => ({
                value: o.key,
                label: `${o.module}: ${o.title}`,
            })),
        },
        ...parameterNames.map((name): FormField => ({
            name: `parameters.${name}`,
            label: `Angabe «${name}»`,
            when: (v) => parametersOf(v).includes(name),
            hint: `Fester Wert oder Platzhalter, z. B. ${placeholders.slice(0, 3).join(', ')}`,
        })),
        {
            name: 'automatic',
            label: 'Automatisch ausführen, sobald die Frist da ist',
            type: 'checkbox',
            when: isType('call'),
        },
        {
            name: 'options',
            label: 'Möglichkeiten',
            type: 'textarea',
            required: true,
            hint: 'Eine je Zeile.',
            when: isType('decision'),
        },
        {
            name: 'approval_roles',
            label: 'Weitere Funktionen, die zustimmen',
            type: 'multi',
            when: isType('approval'),
            options: functionOptions(options.functions),
        },
        {
            name: 'approval_quorum',
            label: 'Nötige Zustimmungen',
            type: 'select',
            when: (v) =>
                isType('approval')(v) && list(v.approval_roles).length > 0,
            options: [
                { value: 'all', label: 'alle' },
                { value: 'majority', label: 'Mehrheit' },
                { value: '1', label: 'eine' },
                { value: '2', label: 'zwei' },
                { value: '3', label: 'drei' },
            ],
        },
        {
            name: 'sub_template',
            label: 'Vorlage des Unterprozesses',
            type: 'select',
            required: true,
            when: isType('subprocess'),
            options: entries(options.templates).filter(
                (o) => o.value !== edit.code,
            ),
        },
        {
            name: 'sub_offset_days',
            label: 'Stichtag des Unterprozesses verschoben um Tage',
            type: 'number',
            when: isType('subprocess'),
        },
        {
            name: 'condition_field',
            label: 'Nur wenn',
            type: 'select',
            options: conditionFields,
            hint: 'Leer: Der Schritt gilt immer.',
        },
        {
            name: 'condition_op',
            label: 'Vergleich',
            type: 'select',
            required: true,
            when: (v) => text(v.condition_field) !== '',
            options: [
                { value: '=', label: 'ist' },
                { value: '!=', label: 'ist nicht' },
                { value: '<', label: 'kleiner als' },
                { value: '>', label: 'grösser als' },
                { value: 'in', label: 'ist eines von' },
            ],
        },
        {
            name: 'condition_value',
            label: 'Wert',
            when: (v) => text(v.condition_field) !== '',
            hint: 'Mehrere Werte mit Komma trennen. Entscheid: approved oder rejected.',
        },
        {
            name: 'informed',
            label: 'Zu informieren',
            type: 'multi',
            options: functionOptions(options.functions),
        },
        {
            name: 'responsibility_number',
            label: 'Aufgabe im Funktionendiagramm',
            type: 'select',
            options: options.responsibilities.map((r) => ({
                value: r.number,
                label: `${r.number} ${r.title}`,
            })),
        },
        {
            name: 'source',
            label: 'Quelle',
            hint: 'Gesetz mit Paragraf, Merkblatt oder interne Grundlage. Ungeprüftes mit «ZU PRÜFEN» kennzeichnen.',
        },
        {
            name: 'checked_version',
            label: 'Geprüfte Fassung',
            placeholder: 'z. B. Nachtrag 132',
        },
    ];

    return contentForm(
        edit,
        {
            title: step ? 'Schritt bearbeiten' : 'Schritt hinzufügen',
            size: 'lg',
            errorPrefix: `steps.${index}.`,
            fields: formFields,
            initial: {
                title: step?.title ?? '',
                type: step?.type ?? 'task',
                role: step?.role ?? '',
                offset_days: step?.offset_days ?? 0,
                deadline_type: step?.deadline_type ?? 'internal',
                predecessors: step?.predecessors ?? [],
                operation: step?.operation ?? '',
                ...Object.fromEntries(
                    Object.entries(step?.parameters ?? {}).map(([k, v]) => [
                        `parameters.${k}`,
                        v,
                    ]),
                ),
                automatic: step?.automatic ?? false,
                options: step?.options.join('\n') ?? '',
                approval_roles: step?.approval_roles ?? [],
                approval_quorum: step?.approval_quorum ?? '',
                sub_template: step?.sub_template ?? '',
                sub_offset_days: step?.sub_offset_days ?? 0,
                condition_field: step?.condition?.field ?? '',
                condition_op: step?.condition?.op ?? '=',
                condition_value: step?.condition?.value ?? '',
                informed: step?.informed ?? [],
                responsibility_number: step?.responsibility_number ?? '',
                source: step?.source ?? '',
                checked_version: step?.checked_version ?? '',
            },
        },
        (v) => {
            const type = text(v.type) as TemplateStep['type'];
            const next: TemplateStep = {
                code: step?.code ?? freeCode(steps),
                title: text(v.title),
                type,
                role: text(v.role),
                offset_days: whole(v.offset_days) as number,
                deadline_type: text(
                    v.deadline_type,
                ) as TemplateStep['deadline_type'],
                predecessors: list(v.predecessors),
                operation: type === 'call' ? text(v.operation) || null : null,
                parameters: Object.fromEntries(
                    parametersOf(v).map((name) => [
                        name,
                        text(v[`parameters.${name}`]),
                    ]),
                ),
                automatic: type === 'call' && v.automatic === true,
                options: type === 'decision' ? lines(v.options) : [],
                form_fields: type === 'form' ? (step?.form_fields ?? []) : [],
                approval_roles:
                    type === 'approval' ? list(v.approval_roles) : [],
                approval_quorum:
                    type === 'approval' && list(v.approval_roles).length > 0
                        ? text(v.approval_quorum) || 'all'
                        : null,
                sub_template:
                    type === 'subprocess' ? text(v.sub_template) || null : null,
                sub_offset_days:
                    type === 'subprocess'
                        ? (whole(v.sub_offset_days) as number)
                        : 0,
                condition: text(v.condition_field)
                    ? {
                          field: text(v.condition_field),
                          op: text(v.condition_op),
                          value: text(v.condition_value),
                      }
                    : null,
                informed: list(v.informed),
                responsibility_number: text(v.responsibility_number) || null,
                source: text(v.source),
                checked_version: text(v.checked_version) || null,
            };

            return { steps: put(steps, index, next) };
        },
    );
}

function freeCode(steps: TemplateStep[]): string {
    let number = steps.length + 1;
    while (steps.some((s) => s.code === `s${number}`)) number++;

    return `s${number}`;
}

/** Angabe beim Start oder, mit `step`, Feld eines Formulars. */
export function fieldForm(
    edit: EditContext,
    field: TemplateField | null,
    step?: TemplateStep,
) {
    const { steps } = edit.content;
    const fields = step ? (step.form_fields ?? []) : edit.content.fields;
    const prefix = step ? `steps.${steps.indexOf(step)}.form_fields` : 'fields';
    const index = field ? fields.indexOf(field) : fields.length;

    return contentForm(
        edit,
        {
            title: `${step ? 'Feld' : 'Angabe'} ${field ? 'bearbeiten' : 'hinzufügen'}`,
            description: step?.title,
            errorPrefix: `${prefix}.${index}.`,
            fields: [
                { name: 'label', label: 'Bezeichnung', required: true },
                {
                    name: 'key',
                    label: 'Platzhalter',
                    required: true,
                    hint: `Kleinbuchstaben ohne Umlaute, z. B. pensum. In ${step ? 'späteren' : 'den'} Schritten als {${step ? `${step.code}.` : ''}pensum}.`,
                },
                {
                    name: 'type',
                    label: 'Art',
                    type: 'select',
                    required: true,
                    options: FIELD_TYPES,
                },
                {
                    name: 'options',
                    label: 'Auswahl',
                    type: 'textarea',
                    required: true,
                    hint: 'Ein Wert je Zeile.',
                    when: (v) => v.type === 'choice',
                },
                { name: 'required', label: 'Pflichtangabe', type: 'checkbox' },
            ],
            initial: {
                label: field?.label ?? '',
                key: field?.key ?? '',
                type: field?.type ?? 'text',
                options: field?.options.join('\n') ?? '',
                required: field?.required ?? false,
            },
        },
        (v) => {
            const next = put(fields, index, {
                key: text(v.key),
                label: text(v.label),
                type: text(v.type) as TemplateField['type'],
                options: v.type === 'choice' ? lines(v.options) : [],
                required: v.required === true,
            });

            return step
                ? {
                      steps: steps.map((s) =>
                          s === step ? { ...s, form_fields: next } : s,
                      ),
                  }
                : { fields: next };
        },
    );
}

export function triggerForm(edit: EditContext) {
    const { triggers } = edit.content;
    const { events, series, templates } = edit.options;

    return contentForm(
        edit,
        {
            title: 'Auslöser hinzufügen',
            errorPrefix: `triggers.${triggers.length}.`,
            fields: [
                {
                    name: 'type',
                    label: 'Art',
                    type: 'select',
                    required: true,
                    options: [
                        {
                            value: 'module_event',
                            label: 'Ereignis eines anderen Moduls',
                        },
                        {
                            value: 'planner_date',
                            label: 'Termin aus EduKSX-Planner',
                        },
                        {
                            value: 'run_completed',
                            label: 'Abschluss eines anderen Ablaufs',
                        },
                    ],
                },
                {
                    name: 'module_event',
                    label: 'Ereignis',
                    type: 'select',
                    required: true,
                    options: entries(events),
                    when: (v) => v.type === 'module_event',
                },
                {
                    name: 'series_key',
                    label: 'Termin',
                    type: 'select',
                    required: true,
                    options: entries(series),
                    when: (v) => v.type === 'planner_date',
                    hint: 'Die Termine liefert EduKSX-Planner.',
                },
                {
                    name: 'template',
                    label: 'Vorlage',
                    type: 'select',
                    required: true,
                    options: entries(templates).filter(
                        (o) => o.value !== edit.code,
                    ),
                    when: (v) => v.type === 'run_completed',
                },
                {
                    name: 'offset_days',
                    label: 'Stichtag verschoben um Tage',
                    type: 'number',
                    when: (v) => v.type !== '',
                },
            ],
            initial: { type: 'module_event', offset_days: 0 },
        },
        (v) => {
            const type = text(v.type) as Trigger['type'];
            const key = (
                {
                    module_event: 'module_event',
                    planner_date: 'series_key',
                    run_completed: 'template',
                } as const
            )[type];
            const added: Trigger = {
                type,
                [key]: text(v[key]),
                offset_days: whole(v.offset_days) as number,
            };

            return { triggers: [...triggers, added] };
        },
    );
}

export function basicsForm(edit: EditContext) {
    return contentForm(
        edit,
        {
            title: 'Stichtag und Verantwortung',
            fields: [
                {
                    name: 'reference_date_label',
                    label: 'Bezeichnung des Stichtags',
                    required: true,
                    placeholder: 'z. B. Eintrittsdatum',
                },
                {
                    name: 'process_owners',
                    label: 'Prozessverantwortliche Funktionen',
                    type: 'multi',
                    options: functionOptions(edit.options.functions),
                    hint: 'Sie dürfen in laufende Abläufe eingreifen.',
                },
            ],
            initial: {
                reference_date_label: edit.content.reference_date_label,
                process_owners: edit.content.process_owners,
            },
        },
        (v) => ({
            reference_date_label: text(v.reference_date_label),
            process_owners: list(v.process_owners),
        }),
    );
}

export function reviewForm(code: string, title: string): FormSpec {
    return {
        title: 'Review erfassen',
        description: title,
        url: `/vorlagen/${code}/review`,
        submit: 'Erfassen',
        fields: [
            {
                name: 'outcome',
                label: 'Ergebnis',
                type: 'select',
                required: true,
                options: [
                    { value: 'unchanged', label: 'Die Vorlage stimmt' },
                    { value: 'change_needed', label: 'Anpassung nötig' },
                ],
            },
            {
                name: 'remark',
                label: 'Bemerkung',
                type: 'textarea',
                hint: 'Pflicht, wenn eine Anpassung nötig ist.',
            },
        ],
    };
}
