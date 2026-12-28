import { router, usePage } from '@inertiajs/react';
import {
    Badge,
    Button,
    DeleteButton,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    ValueBadge,
    VALUE_COLORS,
} from '@eduksx/ui';
import type { ValueColor } from '@eduksx/ui';
import { useState } from 'react';
import type { ReactNode } from 'react';
import FormDialog, { functionOptions } from '@/components/form-dialog';
import type { FormField, FormSpec, Values } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { DEADLINE_TYPES, plural } from '@/lib/format';
import { DEADLINE_OPTIONS } from '@/lib/template-forms';
import type { DeadlineType } from '@/types/flow';
import type { SharedProps } from '@/types/shared';

type Entry = {
    id: string;
    code: string;
    name: string | null;
    description: string | null;
    tooltip: string | null;
    color: ValueColor | null;
    is_active: boolean;
    lock_version: number;
    used: boolean;
    function_group: string | null;
    superior_code: string | null;
    is_external: boolean | null;
    mailbox: string | null;
    deadline_type: DeadlineType | null;
    level: number | null;
    offset_days: number | null;
    recipient: string | null;
    recipient_function: string | null;
    text: string | null;
};
type FunctionName = { code: string; name: string; group: string };
type Catalog =
    | 'kompetenzen'
    | 'funktionen'
    | 'aufgabenbereiche'
    | 'schulhaeuser'
    | 'eskalation';

const DESCRIPTIONS: Record<Catalog, string> = {
    kompetenzen: 'Kürzel, die im Funktionendiagramm gelten.',
    funktionen:
        'Funktionen der Organisation. Abläufe sprechen immer Funktionen an, nie einzelne Personen.',
    aufgabenbereiche: 'Gliederung der Aufgaben im Funktionendiagramm.',
    schulhaeuser:
        'Standorte der Schule. Konten mit Schulhaus sehen nur dessen Abläufe und jene der ganzen Schule. Die Zuteilung steht unter «Konten».',
    eskalation:
        'Wer wann einen Hinweis erhält, wenn eine Frist naht oder verstreicht. Je Fristart gelten eigene Stufen.',
};
const COLOR_NAMES: Record<ValueColor, string> = {
    brand: 'Marke',
    slate: 'Grau',
    sky: 'Himmelblau',
    cyan: 'Cyan',
    teal: 'Petrol',
    emerald: 'Grün',
    amber: 'Gelb',
    orange: 'Orange',
    rose: 'Rot',
    violet: 'Violett',
    indigo: 'Indigo',
    'ci-violet': 'EduKSX Violett',
    'ci-orange': 'EduKSX Orange',
    'ci-blue': 'EduKSX Blau',
};
const RECIPIENTS: Record<string, string> = {
    responsible: 'zuständige Funktion',
    superior: 'vorgesetzte Funktion',
    management: 'Leitung',
    function: 'bestimmte Funktion',
};

export default function Catalogs({
    catalog,
    title,
    entries,
    functions,
}: {
    catalog: Catalog;
    title: string;
    entries: Entry[];
    functions: FunctionName[];
}) {
    const { auth } = usePage<SharedProps>().props;
    const canEdit = auth?.can['catalogs.edit'] ?? false;
    const [form, setForm] = useState<FormSpec | null>(null);
    const url = `/einstellungen/${catalog}`;
    const edit = (entry: Entry | null) =>
        setForm({
            title: entry
                ? `${entry.name ?? entry.code} bearbeiten`
                : 'Eintrag erfassen',
            url: entry ? `${url}/${entry.id}` : url,
            method: entry ? 'put' : 'post',
            submit: 'Speichern',
            fields: [
                ...(entry
                    ? []
                    : [
                          {
                              name: 'code',
                              label: 'Kürzel',
                              required: true,
                              hint: 'Lässt sich später nicht mehr ändern.',
                          },
                      ]),
                ...fieldsOf(catalog, functions),
                {
                    name: 'color',
                    label: 'Farbe',
                    type: 'select',
                    options: VALUE_COLORS.map((c) => ({
                        value: c,
                        label: COLOR_NAMES[c],
                    })),
                },
                {
                    name: 'is_active',
                    label: 'Aktiv',
                    type: 'checkbox',
                    hint: 'Inaktive Einträge lassen sich nicht mehr wählen.',
                },
            ],
            initial: initialOf(catalog, entry),
            payload: (values) => ({
                ...values,
                ...(values.is_external === true ? { mailbox: '' } : {}),
                lock_version: entry?.lock_version,
            }),
        });

    return (
        <AppLayout
            title={title}
            description={DESCRIPTIONS[catalog]}
            actions={
                canEdit ? (
                    <Button onClick={() => edit(null)}>Eintrag erfassen</Button>
                ) : null
            }
        >
            <Table scrollLabel={title}>
                <TableHeader>
                    <TableRow>
                        <TableHead>Kürzel</TableHead>
                        {columnsOf(catalog).map((c) => (
                            <TableHead key={c}>{c}</TableHead>
                        ))}
                        <TableHead>Stand</TableHead>
                        {canEdit ? <TableHead>Aktion</TableHead> : null}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {entries.map((entry) => (
                        <TableRow key={entry.id}>
                            <TableCell>
                                <ValueBadge color={entry.color ?? 'slate'}>
                                    {entry.code}
                                </ValueBadge>
                            </TableCell>
                            {cellsOf(catalog, entry, functions).map((c, i) => (
                                <TableCell key={i}>{c}</TableCell>
                            ))}
                            <TableCell>
                                {entry.is_active ? (
                                    'aktiv'
                                ) : (
                                    <Badge variant="outline">inaktiv</Badge>
                                )}
                            </TableCell>
                            {canEdit ? (
                                <TableCell>
                                    <span className="flex gap-1">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`${entry.code} ändern`}
                                            onClick={() => edit(entry)}
                                        >
                                            Ändern
                                        </Button>
                                        {entry.used ? null : (
                                            <DeleteButton
                                                size="sm"
                                                iconOnly
                                                itemKind="Eintrag"
                                                itemName={
                                                    entry.name ?? entry.code
                                                }
                                                onDelete={() =>
                                                    router.delete(
                                                        `${url}/${entry.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            />
                                        )}
                                    </span>
                                </TableCell>
                            ) : null}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {canEdit ? (
                <p className="text-sm text-muted-foreground">
                    Verwendete Einträge lassen sich nur deaktivieren, nicht
                    löschen.
                </p>
            ) : null}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

function columnsOf(catalog: Catalog): string[] {
    if (catalog === 'eskalation') return ['Fristart', 'Wann', 'An', 'Hinweis'];

    return catalog === 'funktionen'
        ? ['Name', 'Gruppe', 'Vorgesetzt']
        : ['Name', 'Beschreibung'];
}

function cellsOf(
    catalog: Catalog,
    e: Entry,
    functions: FunctionName[],
): ReactNode[] {
    const name = (code: string | null) =>
        functions.find((f) => f.code === code)?.name ?? code;
    if (catalog === 'eskalation') {
        const days = e.offset_days ?? 0;

        return [
            `${DEADLINE_TYPES[e.deadline_type ?? 'internal']}, Stufe ${e.level}`,
            days === 0
                ? 'am Tag der Frist'
                : `${plural(Math.abs(days), 'Tag', 'Tage')} ${days < 0 ? 'vor' : 'nach'} der Frist`,
            e.recipient === 'function'
                ? name(e.recipient_function)
                : RECIPIENTS[e.recipient ?? ''],
            e.text,
        ];
    }
    const label = (
        <>
            {e.name}
            {e.is_external ? <Badge variant="outline">extern</Badge> : null}
            {catalog === 'funktionen' && e.description ? (
                <span className="block text-sm text-muted-foreground">
                    {e.description}
                </span>
            ) : null}
            {e.mailbox ? (
                <span className="block text-sm text-muted-foreground">
                    {e.mailbox}
                </span>
            ) : null}
        </>
    );

    return catalog === 'funktionen'
        ? [label, e.function_group, name(e.superior_code)]
        : [label, e.description];
}

function fieldsOf(catalog: Catalog, functions: FunctionName[]): FormField[] {
    if (catalog === 'eskalation') {
        return [
            {
                name: 'deadline_type',
                label: 'Fristart',
                type: 'select',
                required: true,
                options: DEADLINE_OPTIONS,
            },
            { name: 'level', label: 'Stufe', type: 'number', required: true },
            {
                name: 'offset_days',
                label: 'Tage zur Frist',
                type: 'number',
                required: true,
                hint: 'Minus für Tage davor.',
            },
            {
                name: 'recipient',
                label: 'Hinweis an',
                type: 'select',
                required: true,
                options: Object.entries(RECIPIENTS).map(([value, label]) => ({
                    value,
                    label,
                })),
            },
            {
                name: 'recipient_function',
                label: 'Funktion',
                type: 'select',
                required: true,
                options: functionOptions(functions),
                when: (v) => v.recipient === 'function',
            },
            { name: 'text', label: 'Text des Hinweises', required: true },
        ];
    }

    return [
        { name: 'name', label: 'Name', required: true },
        { name: 'description', label: 'Beschreibung', type: 'textarea' },
        ...(catalog === 'funktionen'
            ? ([
                  { name: 'function_group', label: 'Gruppe', required: true },
                  {
                      name: 'superior_code',
                      label: 'Vorgesetzte Funktion',
                      type: 'select',
                      options: functionOptions(functions),
                      hint: 'Erhält Eskalationen.',
                  },
                  {
                      name: 'is_external',
                      label: 'Externe Stelle',
                      type: 'checkbox',
                      hint: 'Hat kein Konto in Flow.',
                  },
                  {
                      name: 'mailbox',
                      label: 'Funktionspostfach',
                      type: 'email',
                      hint: 'Keine persönliche Adresse. Erhält Hinweise auf neue Mitteilungen, ohne Namen.',
                      when: (v) => v.is_external !== true,
                  },
              ] satisfies FormField[])
            : []),
    ];
}

function initialOf(catalog: Catalog, e: Entry | null): Values {
    const common = { color: e?.color ?? '', is_active: e?.is_active ?? true };
    if (catalog === 'eskalation') {
        return {
            ...common,
            deadline_type: e?.deadline_type ?? 'internal',
            level: e?.level ?? 1,
            offset_days: e?.offset_days ?? 0,
            recipient: e?.recipient ?? 'responsible',
            recipient_function: e?.recipient_function ?? '',
            text: e?.text ?? '',
        };
    }

    return {
        ...common,
        name: e?.name ?? '',
        description: e?.description ?? '',
        ...(catalog === 'funktionen'
            ? {
                  function_group: e?.function_group ?? '',
                  superior_code: e?.superior_code ?? '',
                  is_external: e?.is_external ?? false,
                  mailbox: e?.mailbox ?? '',
              }
            : {}),
    };
}
