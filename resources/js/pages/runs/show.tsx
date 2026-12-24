import {
    Alert,
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    Progress,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    Tabs,
} from '@eduksx/ui';
import { useState } from 'react';
import {
    DeadlineBadge,
    DueOn,
    FunctionBadge,
    functionName,
    RunBadge,
    STEP_STATUS,
    StepBadge,
} from '@/components/badges';
import CallTable, { Pairs } from '@/components/call-table';
import type { Call } from '@/components/call-table';
import { Facts, Nothing } from '@/components/data-list';
import Diagram from '@/components/diagram';
import FormDialog, { functionOptions, REASON } from '@/components/form-dialog';
import type { FormField, FormSpec } from '@/components/form-dialog';
import SourceText from '@/components/source-text';
import StepActions from '@/components/step-actions';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { day, offset } from '@/lib/format';
import { siteField } from '@/lib/site-field';
import { startField } from '@/lib/start-field';
import type {
    FlowFunction,
    RunSummary,
    SiteChoice,
    Step,
    TemplateField,
} from '@/types/flow';

type Run = RunSummary & {
    cancel_reason: string | null;
    process_owners: string[];
    context: { label: string; value: string }[];
    parent: { id: string; number: string; title: string } | null;
    can_intervene: boolean;
    fields: TemplateField[];
    values: Record<string, string>;
};
type Entry = {
    id: number;
    day: string;
    actor_label: string;
    entry_type: string;
    text: string;
    reason: string | null;
};

const ENTRY_TYPES: Record<string, string> = {
    start: 'Start',
    completion: 'Abschluss',
    cancellation: 'Abbruch',
    compensation: 'Rückgängig zu machen',
    decision: 'Entscheid',
    escalation: 'Eskalation',
    intervention: 'Eingriff',
    subprocess: 'Unterprozess',
};

export default function ShowRun({
    run,
    steps,
    journal,
    calls,
    functions,
    addable,
    sites,
}: {
    run: Run;
    steps: Step[];
    journal: Entry[];
    calls: Call[];
    functions: FlowFunction[];
    addable: { value: string; label: string }[];
    sites: SiteChoice;
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const titles = new Map(steps.map((s) => [s.code, s.title]));
    const act = (
        action: string,
        title: string,
        submit: string,
        fields: FormField[],
        more: Partial<FormSpec> = {},
    ) =>
        setForm({
            title,
            submit,
            fields: [...fields, REASON],
            url: `/ablaeufe/${run.id}/${action}`,
            ...more,
        });

    const correct = () => {
        const fields = run.fields.filter((f) => f.key !== 'stichtag');
        act(
            'context',
            'Angaben berichtigen',
            'Berichtigen',
            fields.map((f) => ({ ...startField(f), name: `context.${f.key}` })),
            {
                description:
                    'Gilt für die offenen Schritte. Erledigtes bleibt, wie es ist.',
                initial: Object.fromEntries(
                    fields.map((f) => [
                        `context.${f.key}`,
                        String(run.values[f.key] ?? ''),
                    ]),
                ),
            },
        );
    };

    return (
        <AppLayout
            title={run.subject}
            heading={
                <span className="flex flex-wrap items-center gap-3">
                    {run.subject} <RunBadge status={run.status} />
                </span>
            }
            description={`${run.number} · ${run.title}, Version ${run.version} · gestartet am ${day(run.started_on)}`}
            actions={
                run.can_intervene ? (
                    <>
                        {run.status === 'paused' ? (
                            <Button
                                onClick={() =>
                                    act(
                                        'resume',
                                        'Ablauf fortsetzen',
                                        'Fortsetzen',
                                        [],
                                    )
                                }
                            >
                                Fortsetzen
                            </Button>
                        ) : (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    act(
                                        'pause',
                                        'Ablauf pausieren',
                                        'Pausieren',
                                        [],
                                        {
                                            description:
                                                'Solange der Ablauf pausiert, läuft nichts automatisch und nichts eskaliert.',
                                        },
                                    )
                                }
                            >
                                Pausieren
                            </Button>
                        )}
                        <Button
                            variant="outline"
                            onClick={() =>
                                act(
                                    'reference-date',
                                    `${run.reference_label} verschieben`,
                                    'Verschieben',
                                    [
                                        {
                                            name: 'reference_on',
                                            label: run.reference_label,
                                            type: 'date',
                                            required: true,
                                            hint: 'Alle offenen Fristen rechnen sich neu.',
                                        },
                                    ],
                                    {
                                        initial: {
                                            reference_on: run.reference_on,
                                        },
                                    },
                                )
                            }
                        >
                            Stichtag verschieben
                        </Button>
                        {sites.options.length > 0 ? (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    act(
                                        'site',
                                        'Schulhaus ändern',
                                        'Ändern',
                                        [siteField(sites)],
                                        { initial: { site: run.site ?? '' } },
                                    )
                                }
                            >
                                Schulhaus ändern
                            </Button>
                        ) : null}
                        <Button
                            variant="outline"
                            onClick={() =>
                                act('steps', 'Schritt einfügen', 'Einfügen', [
                                    {
                                        name: 'title',
                                        label: 'Bezeichnung',
                                        required: true,
                                    },
                                    {
                                        name: 'type',
                                        label: 'Art',
                                        type: 'select',
                                        required: true,
                                        options: addable,
                                    },
                                    {
                                        name: 'role',
                                        label: 'Zuständige Funktion',
                                        type: 'select',
                                        required: true,
                                        options: functionOptions(functions),
                                    },
                                    {
                                        name: 'due_on',
                                        label: 'Frist',
                                        type: 'date',
                                        required: true,
                                    },
                                    {
                                        name: 'after',
                                        label: 'Erst nach',
                                        type: 'select',
                                        options: steps.map((s) => ({
                                            value: s.code,
                                            label: `${s.position}. ${s.title}`,
                                        })),
                                    },
                                ])
                            }
                        >
                            Schritt einfügen
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() =>
                                act(
                                    'cancel',
                                    'Ablauf abbrechen',
                                    'Ablauf abbrechen',
                                    [],
                                    {
                                        tone: 'destructive',
                                        description:
                                            'Der Ablauf endet und lässt sich nicht fortsetzen. Was in anderen Modulen schon geschehen ist, steht danach im Journal.',
                                    },
                                )
                            }
                        >
                            Abbrechen
                        </Button>
                    </>
                ) : null
            }
        >
            {run.status === 'paused' ? (
                <Alert variant="warning">
                    Pausiert: Aufgaben erscheinen nicht unter «Meine Aufgaben»,
                    nichts läuft automatisch, nichts eskaliert.
                </Alert>
            ) : null}
            {run.status === 'cancelled' ? (
                <Alert variant="info">
                    Abgebrochen am {day(run.ended_on)}: {run.cancel_reason}
                </Alert>
            ) : null}
            <div className="grid items-start gap-4 lg:grid-cols-2">
                <Card>
                    <CardHeader title="Fortschritt" />
                    <CardContent className="flex flex-col gap-4">
                        <Progress
                            label={`${run.steps_done} von ${run.steps_total} Schritten`}
                            value={run.steps_done}
                            max={run.steps_total}
                            showValue
                        />
                        <Facts
                            items={[
                                {
                                    label: 'Prozessverantwortlich',
                                    value: run.process_owners
                                        .map((c) => functionName(c, functions))
                                        .join(', '),
                                },
                                ...(run.site_name
                                    ? [
                                          {
                                              label: 'Schulhaus',
                                              value: run.site_name,
                                          },
                                      ]
                                    : []),
                                ...(run.trigger
                                    ? [
                                          {
                                              label: 'Ausgelöst durch',
                                              value: run.trigger,
                                          },
                                      ]
                                    : []),
                                ...(run.parent
                                    ? [
                                          {
                                              label: 'Unterprozess von',
                                              value: (
                                                  <TextLink
                                                      href={`/ablaeufe/${run.parent.id}`}
                                                  >
                                                      {run.parent.number}{' '}
                                                      {run.parent.title}
                                                  </TextLink>
                                              ),
                                          },
                                      ]
                                    : []),
                            ]}
                        />
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader
                        title="Angaben"
                        action={
                            run.fields.length > 0 ? (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => correct()}
                                >
                                    Berichtigen
                                </Button>
                            ) : null
                        }
                    />
                    <CardContent>
                        <Facts items={run.context} />
                    </CardContent>
                </Card>
            </div>
            <Tabs
                label="Ansichten des Ablaufs"
                tabs={[
                    {
                        id: 'steps',
                        title: 'Schritte',
                        content: (
                            <StepTable
                                runId={run.id}
                                steps={steps}
                                functions={functions}
                                titles={titles}
                            />
                        ),
                    },
                    {
                        id: 'diagram',
                        title: 'Ablaufbild',
                        content: (
                            <Diagram
                                functions={functions}
                                steps={steps.map((s) => ({
                                    ...s,
                                    conditional: s.condition !== '',
                                    note: `${STEP_STATUS[s.status][0]} · ${day(s.due_on)}`,
                                }))}
                            />
                        ),
                    },
                    {
                        id: 'journal',
                        title: `Journal (${journal.length})`,
                        content: <Journal entries={journal} />,
                    },
                    {
                        id: 'calls',
                        title: `Aufrufe (${calls.length})`,
                        content:
                            calls.length > 0 ? (
                                <CallTable calls={calls} />
                            ) : (
                                <Nothing title="Noch kein Aufruf an ein anderes Modul" />
                            ),
                    },
                ]}
            />
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

function StepTable({
    runId,
    steps,
    functions,
    titles,
}: {
    runId: string;
    steps: Step[];
    functions: FlowFunction[];
    titles: Map<string, string>;
}) {
    const state = (step: Step) => <StepState step={step} />;
    const buttons = (step: Step) => (
        <StepActions
            runId={runId}
            step={step}
            functions={functions}
            interventions
        />
    );

    return (
        <Table scrollLabel="Schritte">
            <TableHeader>
                <TableRow>
                    <TableHead numeric>Nr.</TableHead>
                    <TableHead>Schritt</TableHead>
                    <TableHead>Zuständig</TableHead>
                    <TableHead>Frist</TableHead>
                    <TableHead className="max-md:hidden">Stand</TableHead>
                    <TableHead className="max-md:hidden">Aktion</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {steps.map((step) => (
                    <TableRow
                        key={step.id}
                        className={
                            step.status === 'skipped' ||
                            step.status === 'cancelled'
                                ? 'text-muted-foreground'
                                : undefined
                        }
                    >
                        <TableCell numeric>{step.position}</TableCell>
                        <TableCell className="md:min-w-64">
                            <span className="font-medium">{step.title}</span>
                            <span className="block text-sm text-muted-foreground">
                                {step.operation
                                    ? `Aufruf an EduKSX-${step.operation.module}: ${step.operation.title}`
                                    : step.type_label}
                                {step.automatic ? ', automatisch' : ''}
                            </span>
                            {step.is_added ? (
                                <Badge variant="outline">eingefügt</Badge>
                            ) : null}
                            <StepDetails step={step} titles={titles} />
                            {/* Auf dem Telefon ohne seitliches Schieben bedienbar */}
                            <div className="mt-2 grid gap-2 md:hidden">
                                {state(step)}
                                {buttons(step)}
                            </div>
                        </TableCell>
                        <TableCell>
                            <FunctionBadge
                                code={step.role}
                                functions={functions}
                            />
                            <Responsible step={step} functions={functions} />
                        </TableCell>
                        <TableCell>
                            <DueOn {...step} />
                            <span className="block text-xs text-muted-foreground">
                                {offset(step.offset_days)}
                            </span>
                        </TableCell>
                        <TableCell className="min-w-36 max-md:hidden">
                            {state(step)}
                        </TableCell>
                        <TableCell className="min-w-44 max-md:hidden">
                            {buttons(step)}
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

/** Stand, Ergebnis und Bemerkung eines Schritts */
function StepState({ step }: { step: Step }) {
    return (
        <>
            <span className="flex flex-wrap gap-1">
                <StepBadge status={step.status} />
                <DeadlineBadge deadline={step.deadline} />
            </span>
            {step.error ? (
                <span className="block text-sm text-destructive">
                    {step.error}
                </span>
            ) : null}
            <Pairs
                values={step.result}
                labels={Object.fromEntries(
                    step.form_fields.map((f) => [f.key, f.label]),
                )}
            />
            {step.done_on ? (
                <span className="block text-xs text-muted-foreground">
                    {day(step.done_on)}
                    {step.done_by ? `, ${step.done_by}` : ''}
                </span>
            ) : null}
            {step.remark ? (
                <span className="block text-xs text-muted-foreground">
                    {step.remark}
                </span>
            ) : null}
            {step.child_run_id && step.status !== 'running' ? (
                <span className="block text-sm">
                    <TextLink href={`/ablaeufe/${step.child_run_id}`}>
                        Unterprozess
                    </TextLink>
                </span>
            ) : null}
        </>
    );
}

function StepDetails({
    step,
    titles,
}: {
    step: Step;
    titles: Map<string, string>;
}) {
    return (
        <details className="mt-1 text-sm">
            <summary className="w-fit cursor-pointer text-muted-foreground">
                Einzelheiten
            </summary>
            <div className="mt-2">
                <Facts
                    items={[
                        {
                            label: 'Quelle',
                            value: <SourceText text={step.source} />,
                        },
                        ...(step.condition
                            ? [
                                  {
                                      label: 'Nur wenn',
                                      value: `${step.condition}${step.condition_lifted ? ' (aufgehoben)' : ''}`,
                                  },
                              ]
                            : []),
                        ...(step.predecessors.length > 0
                            ? [
                                  {
                                      label: 'Erst nach',
                                      value: step.predecessors
                                          .map((p) => titles.get(p) ?? p)
                                          .join(', '),
                                  },
                              ]
                            : []),
                        ...(step.informed.length > 0
                            ? [
                                  {
                                      label: 'Informiert',
                                      value: step.informed.join(', '),
                                  },
                              ]
                            : []),
                        ...(step.responsibility
                            ? [
                                  {
                                      label: 'Funktionendiagramm',
                                      value: [
                                          `${step.responsibility.number} ${step.responsibility.title ?? ''}`,
                                          ...step.responsibility.features,
                                      ].join(' · '),
                                  },
                              ]
                            : []),
                        ...(Object.keys(step.parameters ?? {}).length > 0
                            ? [
                                  {
                                      label: 'Angaben',
                                      value: <Pairs values={step.parameters} />,
                                  },
                              ]
                            : []),
                    ]}
                />
            </div>
        </details>
    );
}

function Responsible({
    step,
    functions,
}: {
    step: Step;
    functions: FlowFunction[];
}) {
    const change = step.authority_change as {
        from: string;
        reason: string;
        open: boolean;
    } | null;
    const first = (step.four_eyes as { first?: { function: string } } | null)
        ?.first;
    const lines = [
        step.delegated_to
            ? `ausgeführt durch ${functionName(step.delegated_to, functions)}`
            : null,
        step.substitutes.length > 0
            ? `abwesend, Vertretung: ${step.substitutes.join(', ')}`
            : null,
        first
            ? `1. Prüfung durch ${functionName(first.function, functions)}`
            : null,
        change ? `statt ${change.from}: ${change.reason}` : null,
        step.approval
            ? `${step.approval.needed} von ${step.approval.roles.length} Zustimmungen: ${step.approval.roles
                  .map(
                      (r) =>
                          `${r} ${{ approved: 'ja', rejected: 'nein' }[step.approval?.votes[r] ?? ''] ?? 'offen'}`,
                  )
                  .join(', ')}`
            : null,
    ].filter((line) => line !== null);

    return lines.map((line) => (
        <span key={line} className="block text-xs text-muted-foreground">
            {line}
        </span>
    ));
}

function Journal({ entries }: { entries: Entry[] }) {
    return entries.length === 0 ? (
        <Nothing title="Noch keine Einträge" />
    ) : (
        <Table scrollLabel="Journal">
            <TableHeader>
                <TableRow>
                    <TableHead>Tag</TableHead>
                    <TableHead>Art</TableHead>
                    <TableHead>Was</TableHead>
                    <TableHead>Wer</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {entries.map((entry) => (
                    <TableRow key={entry.id}>
                        <TableCell className="tabular-nums">
                            {day(entry.day)}
                        </TableCell>
                        <TableCell>
                            {ENTRY_TYPES[entry.entry_type] ?? entry.entry_type}
                        </TableCell>
                        <TableCell className="min-w-64">
                            {entry.text}
                            {entry.reason ? (
                                <span className="block text-sm text-muted-foreground">
                                    Begründung: {entry.reason}
                                </span>
                            ) : null}
                        </TableCell>
                        <TableCell>{entry.actor_label}</TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
