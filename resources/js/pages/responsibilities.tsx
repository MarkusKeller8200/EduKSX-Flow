import { router, usePage } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    Checkbox,
    DeleteButton,
    SearchField,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    ValueBadge,
} from '@eduksx/ui';
import type { ValueColor } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing, Section } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { day, matches } from '@/lib/format';
import type { FlowFunction } from '@/types/flow';
import type { SharedProps } from '@/types/shared';

type Assignment = {
    competence: string;
    amount_limit?: number;
    valid_until?: string;
    condition?: string;
    scope?: string;
    four_eyes?: boolean;
    collective?: boolean;
    delegable?: boolean;
};
type Task = {
    id: string;
    number: string;
    title: string;
    task_area: string | null;
    assignments: Record<string, Assignment>;
    lock_version: number;
    uses: string[];
    findings: { kind: FindingKind; text: string }[];
};
type FindingKind = 'decision' | 'execution' | 'conflict' | 'separation';
type Entry = {
    code: string;
    name: string;
    description?: string | null;
    color?: ValueColor | null;
};

const FINDINGS: Record<FindingKind, string> = {
    decision: 'Fehlender Entscheid',
    execution: 'Fehlende Ausführung',
    conflict: 'Konflikt',
    separation: 'Funktionstrennung',
};

export default function Responsibilities({
    tasks,
    functions,
    competences,
    areas,
}: {
    tasks: Task[];
    functions: FlowFunction[];
    competences: Entry[];
    areas: Entry[];
}) {
    const { auth } = usePage<SharedProps>().props;
    const canEdit = auth?.can['responsibilities.edit'] ?? false;
    const [query, setQuery] = useState('');
    const [form, setForm] = useState<FormSpec | null>(null);
    const [onlyFindings, setOnlyFindings] = useState(false);
    const conspicuous = tasks.filter((t) => t.findings.length > 0).length;
    // nach der letzten Korrektur nicht vor einer leeren Tabelle stehen
    const filtered = onlyFindings && conspicuous > 0;
    const shown = tasks.filter(
        (t) =>
            matches(query, t.number, t.title) &&
            (!filtered || t.findings.length > 0),
    );
    // nur Funktionen, die in einer Aufgabe vorkommen: die Tabelle bleibt lesbar
    const columns = functions.filter((f) =>
        shown.some((t) => t.assignments[f.code]),
    );
    const color = (competence: string) =>
        competences.find((c) => c.code === /[A-Z]+/.exec(competence)?.[0])
            ?.color ?? 'slate';

    const editTask = (task: Task | null) =>
        setForm({
            title: task ? 'Aufgabe bearbeiten' : 'Aufgabe erfassen',
            url: `/funktionendiagramm${task ? `/${task.id}` : ''}`,
            method: task ? 'put' : 'post',
            submit: 'Speichern',
            fields: [
                {
                    name: 'number',
                    label: 'Nummer',
                    required: true,
                    placeholder: 'z. B. 3.7',
                },
                { name: 'title', label: 'Aufgabe', required: true },
                {
                    name: 'task_area',
                    label: 'Aufgabenbereich',
                    type: 'select',
                    options: areas.map((a) => ({
                        value: a.code,
                        label: `${a.code} ${a.name}`,
                    })),
                },
            ],
            initial: {
                number: task?.number ?? '',
                title: task?.title ?? '',
                task_area: task?.task_area ?? '',
            },
            payload: (values) => ({
                ...values,
                assignments: task?.assignments ?? {},
                lock_version: task?.lock_version,
            }),
        });

    const editAssignment = (task: Task, fn: FlowFunction) => {
        const current = task.assignments[fn.code];
        setForm({
            title: `${task.number} ${task.title}`,
            description: `Kompetenz von ${fn.name}. Leer: keine.`,
            url: `/funktionendiagramm/${task.id}`,
            method: 'put',
            submit: 'Speichern',
            size: 'lg',
            errorPrefix: `assignments.${fn.code}.`,
            fields: [
                {
                    name: 'competence',
                    label: 'Kompetenz',
                    placeholder: 'z. B. E, V/I oder E1',
                    hint: competences
                        .map((c) => `${c.code} ${c.name}`)
                        .join(', '),
                },
                {
                    name: 'amount_limit',
                    label: 'Betragsgrenze in Franken',
                    type: 'number',
                },
                {
                    name: 'scope',
                    label: 'Geltungsbereich',
                    placeholder: 'z. B. nur eigene Schuleinheit',
                },
                { name: 'condition', label: 'Bedingung' },
                { name: 'valid_until', label: 'Befristet bis', type: 'date' },
                { name: 'four_eyes', label: 'Vier Augen', type: 'checkbox' },
                {
                    name: 'collective',
                    label: 'Entscheid als Gremium',
                    type: 'checkbox',
                },
                { name: 'delegable', label: 'Delegierbar', type: 'checkbox' },
            ],
            initial: {
                competence: current?.competence ?? '',
                amount_limit: current?.amount_limit ?? '',
                scope: current?.scope ?? '',
                condition: current?.condition ?? '',
                valid_until: current?.valid_until ?? '',
                four_eyes: current?.four_eyes ?? false,
                collective: current?.collective ?? false,
                delegable: current?.delegable ?? false,
            },
            payload: (values) => {
                const { [fn.code]: _removed, ...others } = task.assignments;

                return {
                    number: task.number,
                    title: task.title,
                    task_area: task.task_area,
                    lock_version: task.lock_version,
                    assignments:
                        values.competence === ''
                            ? others
                            : { ...others, [fn.code]: values },
                };
            },
        });
    };

    return (
        <AppLayout
            title="Funktionendiagramm"
            description="Wer entscheidet, vorbereitet oder mitwirkt. Schritte mit Bezug auf eine Aufgabe prüfen Betragsgrenzen und Vier-Augen-Regeln beim Erledigen."
            actions={
                canEdit ? (
                    <Button onClick={() => editTask(null)}>
                        Aufgabe erfassen
                    </Button>
                ) : null
            }
        >
            <SearchField
                aria-label="Aufgaben filtern"
                placeholder="Nummer oder Aufgabe"
                value={query}
                onValueChange={setQuery}
            />
            {conspicuous > 0 ? (
                <Alert
                    variant="info"
                    title={
                        conspicuous === 1
                            ? '1 Aufgabe mit Auffälligkeiten'
                            : `${conspicuous} Aufgaben mit Auffälligkeiten`
                    }
                >
                    Flow prüft auf fehlende Entscheide, fehlende Ausführung,
                    Konflikte und Funktionstrennung. Es sind Hinweise, sie
                    sperren nichts.
                    <Checkbox
                        className="mt-2"
                        label="Nur Auffälligkeiten"
                        checked={filtered}
                        onChange={(e) => setOnlyFindings(e.target.checked)}
                    />
                </Alert>
            ) : null}
            {shown.length === 0 ? (
                <Nothing title="Keine Aufgabe gefunden" />
            ) : (
                <Table scrollLabel="Funktionendiagramm">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Aufgabe</TableHead>
                            {columns.map((f) => (
                                <TableHead key={f.code}>
                                    <abbr
                                        title={f.name}
                                        className="no-underline"
                                    >
                                        {f.code}
                                    </abbr>
                                </TableHead>
                            ))}
                            {canEdit ? <TableHead>Aktion</TableHead> : null}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {shown.map((task) => (
                            <TableRow key={task.id}>
                                <TableCell className="min-w-64">
                                    <span className="font-medium">
                                        {task.number}
                                    </span>{' '}
                                    {task.title}
                                    {task.uses.length > 0 ? (
                                        <span className="block text-xs text-muted-foreground">
                                            {task.uses.join(', ')}
                                        </span>
                                    ) : null}
                                    {task.findings.map((f) => (
                                        <span
                                            key={f.text}
                                            className="mt-1 block text-xs"
                                        >
                                            <Badge variant="warning">
                                                {FINDINGS[f.kind]}
                                            </Badge>{' '}
                                            {f.text}
                                        </span>
                                    ))}
                                </TableCell>
                                {columns.map((f) => (
                                    <TableCell key={f.code}>
                                        <Competence
                                            assignment={
                                                task.assignments[f.code]
                                            }
                                            color={color(
                                                task.assignments[f.code]
                                                    ?.competence ?? '',
                                            )}
                                            label={`${f.name}, ${task.number} ${task.title}`}
                                            onEdit={
                                                canEdit
                                                    ? () =>
                                                          editAssignment(
                                                              task,
                                                              f,
                                                          )
                                                    : undefined
                                            }
                                        />
                                    </TableCell>
                                ))}
                                {canEdit ? (
                                    <TableCell>
                                        <span className="flex gap-1">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                aria-label={`Aufgabe ${task.number} ändern`}
                                                onClick={() => editTask(task)}
                                            >
                                                Ändern
                                            </Button>
                                            <AddFunction
                                                task={task}
                                                functions={functions}
                                                onSelect={(f) =>
                                                    editAssignment(task, f)
                                                }
                                            />
                                            <DeleteButton
                                                size="sm"
                                                iconOnly
                                                itemKind="Aufgabe"
                                                itemName={`${task.number} ${task.title}`}
                                                disabled={task.uses.length > 0}
                                                onDelete={() =>
                                                    router.delete(
                                                        `/funktionendiagramm/${task.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            />
                                        </span>
                                    </TableCell>
                                ) : null}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            <Section title="Kompetenzen">
                <ul className="grid gap-2 text-sm md:grid-cols-2">
                    {competences.map((c) => (
                        <li key={c.code} className="flex gap-2">
                            <ValueBadge color={c.color ?? 'slate'}>
                                {c.code}
                            </ValueBadge>
                            <span>
                                {c.name}
                                {c.description ? `: ${c.description}` : ''}
                            </span>
                        </li>
                    ))}
                </ul>
            </Section>
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

/** Funktion ohne Spalte in der Tabelle zuteilen. */
function AddFunction({
    task,
    functions,
    onSelect,
}: {
    task: Task;
    functions: FlowFunction[];
    onSelect: (fn: FlowFunction) => void;
}) {
    return (
        <select
            aria-label={`Funktion bei Aufgabe ${task.number} zuteilen`}
            className="h-8 w-32 rounded-md border border-input bg-background px-2 text-sm focus-visible:outline-2 focus-visible:outline-ring"
            value=""
            onChange={(e) => {
                const found = functions.find((f) => f.code === e.target.value);
                if (found) onSelect(found);
            }}
        >
            <option value="">Funktion …</option>
            {functions
                .filter((f) => !task.assignments[f.code])
                .map((f) => (
                    <option key={f.code} value={f.code}>
                        {f.name}
                    </option>
                ))}
        </select>
    );
}

function Competence({
    assignment,
    color,
    label,
    onEdit,
}: {
    assignment: Assignment | undefined;
    color: ValueColor;
    label: string;
    onEdit?: () => void;
}) {
    if (!assignment) return null;
    const details = [
        assignment.amount_limit
            ? `bis CHF ${assignment.amount_limit.toLocaleString('de-CH')}`
            : null,
        assignment.four_eyes ? 'vier Augen' : null,
        assignment.collective ? 'als Gremium' : null,
        assignment.delegable ? 'delegierbar' : null,
        assignment.scope,
        assignment.condition,
        assignment.valid_until ? `bis ${day(assignment.valid_until)}` : null,
    ].filter((d) => d);
    const badge = (
        <ValueBadge color={color}>{assignment.competence}</ValueBadge>
    );

    return (
        <>
            {onEdit ? (
                <button
                    type="button"
                    aria-label={`${assignment.competence}: ${label}`}
                    className="cursor-pointer rounded-sm focus-visible:outline-2 focus-visible:outline-ring"
                    onClick={onEdit}
                >
                    {badge}
                </button>
            ) : (
                badge
            )}
            {details.length > 0 ? (
                <span className="block max-w-32 text-xs text-muted-foreground">
                    {details.join(', ')}
                </span>
            ) : null}
        </>
    );
}
