import { Link, router, usePage } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    buttonClasses,
    Card,
    CardContent,
    CardHeader,
    CheckResults,
    DeleteButton,
    Field,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    Tabs,
} from '@eduksx/ui';
import { useState } from 'react';
import { FunctionBadge, functionName } from '@/components/badges';
import { Facts, Nothing, Section } from '@/components/data-list';
import Diagram from '@/components/diagram';
import DiffList, { isEmptyDiff } from '@/components/diff';
import type { Diff } from '@/components/diff';
import FormDialog, { REASON } from '@/components/form-dialog';
import type { FormSpec, Option } from '@/components/form-dialog';
import SourceText from '@/components/source-text';
import { ReviewBadge, TemplateBadge } from '@/components/template-badges';
import ViewLinks from '@/components/view-links';
import { fieldLabel } from '@/lib/operation-fields';
import AppLayout from '@/layouts/app-layout';
import { day, DEADLINE_TYPES, offset, plural } from '@/lib/format';
import {
    basicsForm,
    entries,
    fieldForm,
    reviewForm,
    saveRequest,
    stepForm,
    triggerForm,
} from '@/lib/template-forms';
import type { EditContext, EditorOptions } from '@/lib/template-forms';
import type {
    TemplateContent,
    TemplateField,
    TemplateFigures,
    TemplateStep,
    TemplateSummary,
} from '@/types/flow';
import type { SharedProps } from '@/types/shared';

type Detail = TemplateSummary & {
    lock_version: number;
    content: TemplateContent;
    findings: { error: boolean; step: string | null; text: string }[];
    valid_from: string | null;
    valid_until: string | null;
    process_documents: string | null;
    origin: string | null;
    origin_version: number | null;
    released_on: string | null;
    released_by: string | null;
};
type Version = {
    version: number;
    title: string;
    released_on: string;
    released_by: string | null;
    reason: string;
    steps: number;
};
type Statistics = {
    period: { key: '12-monate' | 'vorjahr'; from: string; to: string };
    minimum: number;
    figures: TemplateFigures | null;
};
type Review = {
    id: string;
    reviewed_on: string;
    outcome: 'unchanged' | 'change_needed';
    remark: string | null;
    occasion: string | null;
};

const INTERVALS: Option[] = [
    { value: '6', label: 'halbjährlich' },
    { value: '12', label: 'jährlich' },
    { value: '24', label: 'alle 2 Jahre' },
    { value: '36', label: 'alle 3 Jahre' },
    { value: '48', label: 'alle 4 Jahre' },
    { value: '60', label: 'alle 5 Jahre' },
];
const OPERATORS: Record<string, string> = {
    '=': 'ist',
    '!=': 'ist nicht',
    '<': 'kleiner als',
    '>': 'grösser als',
    in: 'ist eines von',
};

export default function ShowTemplate({
    template,
    versions,
    local_changes,
    comparison,
    statistics,
    reviews,
    options,
}: {
    template: Detail;
    versions: Version[];
    local_changes: Diff | null;
    comparison: { from: string; to: string; choices: Option[]; diff: Diff };
    statistics: Statistics | null;
    reviews: Review[];
    options: EditorOptions;
}) {
    const { auth } = usePage<SharedProps>().props;
    const [form, setForm] = useState<FormSpec | null>(null);
    const { content } = template;
    const archived = template.status === 'archived';
    const canEdit = !archived && (auth?.can['templates.edit'] ?? false);
    const canSteer = !archived && (auth?.can.steering ?? false);
    const edit: EditContext = {
        code: template.code,
        lockVersion: template.lock_version,
        content,
        options,
    };
    const url = `/vorlagen/${template.code}`;
    const save = (change: Partial<TemplateContent>) => {
        const request = saveRequest(edit, { ...content, ...change });
        router.put(request.url, request.data as never, {
            preserveScroll: true,
        });
    };
    const openStep = (code: string) => {
        const step = content.steps.find((s) => s.code === code);
        if (step) setForm(stepForm(edit, step));
    };
    const typeLabel = (step: TemplateStep) =>
        options.types.find((t) => t.value === step.type)?.label ?? step.type;

    return (
        <AppLayout
            title={template.title}
            heading={
                <span className="flex flex-wrap items-center gap-3">
                    {template.title} <TemplateBadge status={template.status} />
                </span>
            }
            description={`Version ${template.version}. ${template.description ?? ''}`}
            actions={
                <>
                    {template.status === 'released' &&
                    auth?.can['runs.start'] ? (
                        <Link
                            href={`/ablaeufe/neu/${template.code}`}
                            className={buttonClasses()}
                        >
                            Ablauf starten
                        </Link>
                    ) : null}
                    {template.status === 'draft' &&
                    auth?.can['templates.release'] ? (
                        <Button
                            disabled={template.errors > 0}
                            title={
                                template.errors > 0
                                    ? 'Zuerst die Fehler beheben'
                                    : undefined
                            }
                            onClick={() =>
                                setForm({
                                    title: `Version ${template.version} freigeben`,
                                    description:
                                        'Neue Abläufe verwenden ab dann diese Fassung. Laufende bleiben auf ihrer Version.',
                                    url: `${url}/release`,
                                    submit: 'Freigeben',
                                    fields: [
                                        {
                                            ...REASON,
                                            label: 'Was hat sich geändert?',
                                            hint: 'Steht bei der Version.',
                                        },
                                    ],
                                    payload: (values) => ({
                                        ...values,
                                        lock_version: template.lock_version,
                                    }),
                                })
                            }
                        >
                            Freigeben
                        </Button>
                    ) : null}
                    {auth?.can['templates.edit'] ? (
                        <>
                            <Button
                                variant="outline"
                                onClick={() =>
                                    setForm({
                                        title: 'Vorlage kopieren',
                                        url: `${url}/copy`,
                                        submit: 'Kopieren',
                                        fields: [
                                            {
                                                name: 'title',
                                                label: 'Name der Kopie',
                                                required: true,
                                            },
                                        ],
                                        initial: {
                                            title: `${template.title} (Kopie)`,
                                        },
                                    })
                                }
                            >
                                Kopieren
                            </Button>
                            {template.status === 'draft' &&
                            versions.length > 0 ? (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        setForm({
                                            title: 'Entwurf verwerfen',
                                            description:
                                                'Alle Änderungen seit der letzten Freigabe gehen verloren.',
                                            url: `${url}/discard`,
                                            submit: 'Verwerfen',
                                            tone: 'destructive',
                                        })
                                    }
                                >
                                    Entwurf verwerfen
                                </Button>
                            ) : null}
                            <Button
                                variant="outline"
                                onClick={() =>
                                    archived
                                        ? router.post(`${url}/restore`)
                                        : setForm({
                                              title: 'Vorlage archivieren',
                                              description:
                                                  'Sie lässt sich danach nicht mehr starten. Laufende Abläufe gehen weiter.',
                                              url: `${url}/archive`,
                                              submit: 'Archivieren',
                                          })
                                }
                            >
                                {archived ? 'Wieder aktivieren' : 'Archivieren'}
                            </Button>
                        </>
                    ) : null}
                </>
            }
        >
            {canEdit && template.status === 'released' ? (
                <p className="text-sm text-muted-foreground">
                    Eine Änderung an Schritten, Angaben oder Auslösern macht
                    daraus den Entwurf der Version {template.version + 1}.
                </p>
            ) : null}
            {template.findings.length > 0 ? (
                <CheckResults
                    title="Prüfung der Vorlage"
                    results={template.findings.map((f, i) => ({
                        id: String(i),
                        level: f.error ? 'error' : 'warning',
                        message: f.text,
                        where:
                            content.steps.find((s) => s.code === f.step)
                                ?.title ?? undefined,
                        onJump:
                            f.step && canEdit
                                ? () => openStep(f.step ?? '')
                                : undefined,
                    }))}
                />
            ) : archived ? null : (
                <Alert variant="success">
                    Prüfung ohne Befund: Reihenfolge, Angaben und
                    Zuständigkeiten passen zusammen.
                </Alert>
            )}
            <Card>
                <CardHeader
                    title="Stichtag und Verantwortung"
                    action={
                        canEdit ? (
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => setForm(basicsForm(edit))}
                            >
                                Bearbeiten
                            </Button>
                        ) : undefined
                    }
                />
                <CardContent>
                    <Facts
                        items={[
                            {
                                label: 'Stichtag',
                                value: content.reference_date_label,
                            },
                            {
                                label: 'Prozessverantwortlich',
                                value: content.process_owners
                                    .map((c) =>
                                        functionName(c, options.functions),
                                    )
                                    .join(', '),
                            },
                            {
                                label: 'Startet automatisch',
                                value:
                                    template.triggers.join('; ') ||
                                    'nein, nur von Hand',
                            },
                        ]}
                    />
                </CardContent>
            </Card>
            {statistics ? <StatisticsCard url={url} {...statistics} /> : null}
            <Tabs
                label="Teile der Vorlage"
                tabs={[
                    {
                        id: 'diagram',
                        title: 'Ablaufbild',
                        content: (
                            <div className="flex flex-col gap-2">
                                <p className="text-sm text-muted-foreground">
                                    Je Funktion eine Bahn, von links nach rechts
                                    die Reihenfolge. Gestrichelt: nur unter
                                    einer Bedingung.
                                    {canEdit
                                        ? ' Schritt anklicken zum Bearbeiten.'
                                        : ''}
                                </p>
                                <Diagram
                                    functions={options.functions}
                                    onSelect={canEdit ? openStep : undefined}
                                    steps={content.steps.map((s) => ({
                                        code: s.code,
                                        role: s.role,
                                        title: s.title,
                                        predecessors: s.predecessors,
                                        offset_days: s.offset_days,
                                        conditional: s.condition !== null,
                                        note: `${typeLabel(s)} · ${offset(s.offset_days)}`,
                                    }))}
                                />
                            </div>
                        ),
                    },
                    {
                        id: 'steps',
                        title: `Schritte (${content.steps.length})`,
                        content: (
                            <StepList
                                edit={edit}
                                canEdit={canEdit}
                                typeLabel={typeLabel}
                                onEdit={(step) => setForm(stepForm(edit, step))}
                                onSave={save}
                            />
                        ),
                    },
                    {
                        id: 'fields',
                        title: 'Angaben',
                        content: (
                            <div className="flex flex-col gap-8">
                                <Section title="Beim Start">
                                    <p className="max-w-3xl text-sm text-muted-foreground">
                                        Diese Angaben erfasst, wer den Ablauf
                                        startet. In den Schritten stehen sie als
                                        Platzhalter bereit, dazu Daten wie{' '}
                                        <code>{'{stichtag-14}'}</code> und
                                        Ergebnisse früherer Schritte wie{' '}
                                        <code>{'{o5.benutzername}'}</code>.
                                    </p>
                                    <FieldList
                                        label="Angaben beim Start"
                                        fields={content.fields}
                                        fixed={['person', 'stichtag']}
                                        canEdit={canEdit}
                                        onEdit={(field) =>
                                            setForm(fieldForm(edit, field))
                                        }
                                        onSave={(fields) => save({ fields })}
                                    />
                                </Section>
                                {content.steps
                                    .filter((s) => s.type === 'form')
                                    .map((step) => (
                                        <Section
                                            key={step.code}
                                            title={`Formular «${step.title}»`}
                                        >
                                            <FieldList
                                                label={`Felder von «${step.title}»`}
                                                fields={step.form_fields ?? []}
                                                prefix={`${step.code}.`}
                                                canEdit={canEdit}
                                                onEdit={(field) =>
                                                    setForm(
                                                        fieldForm(
                                                            edit,
                                                            field,
                                                            step,
                                                        ),
                                                    )
                                                }
                                                onSave={(form_fields) =>
                                                    save({
                                                        steps: content.steps.map(
                                                            (s) =>
                                                                s === step
                                                                    ? {
                                                                          ...s,
                                                                          form_fields,
                                                                      }
                                                                    : s,
                                                        ),
                                                    })
                                                }
                                            />
                                        </Section>
                                    ))}
                            </div>
                        ),
                    },
                    {
                        id: 'triggers',
                        title: `Auslöser (${content.triggers.length})`,
                        content: (
                            <div className="flex flex-col items-start gap-4">
                                <p className="text-sm text-muted-foreground">
                                    Nur freigegebene Vorlagen starten
                                    automatisch. Gibt es zum gleichen Stichtag
                                    schon einen Ablauf mit gleicher Bezeichnung,
                                    startet kein zweiter.
                                </p>
                                <ul className="flex flex-col gap-2 text-sm">
                                    {template.triggers.map((text, index) => (
                                        <li
                                            key={text}
                                            className="flex items-center gap-3"
                                        >
                                            {text}
                                            {canEdit ? (
                                                <DeleteButton
                                                    size="sm"
                                                    iconOnly
                                                    itemKind="Auslöser"
                                                    itemName={text}
                                                    onDelete={() =>
                                                        save({
                                                            triggers:
                                                                content.triggers.filter(
                                                                    (_, i) =>
                                                                        i !==
                                                                        index,
                                                                ),
                                                        })
                                                    }
                                                />
                                            ) : null}
                                        </li>
                                    ))}
                                </ul>
                                {canEdit ? (
                                    <Button
                                        variant="outline"
                                        onClick={() =>
                                            setForm(triggerForm(edit))
                                        }
                                    >
                                        Auslöser hinzufügen
                                    </Button>
                                ) : null}
                            </div>
                        ),
                    },
                    {
                        id: 'process',
                        title: 'Prozessblatt',
                        content: (
                            <ProcessSheet
                                template={template}
                                options={options}
                                reviews={reviews}
                                canSteer={canSteer}
                                onOpen={setForm}
                            />
                        ),
                    },
                    {
                        id: 'versions',
                        title: `Versionen (${versions.length})`,
                        content: (
                            <Versions
                                url={url}
                                template={template}
                                versions={versions}
                                comparison={comparison}
                                localChanges={local_changes}
                            />
                        ),
                    },
                ]}
            />
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

function StepList({
    edit,
    canEdit,
    typeLabel,
    onEdit,
    onSave,
}: {
    edit: EditContext;
    canEdit: boolean;
    typeLabel: (step: TemplateStep) => string;
    onEdit: (step: TemplateStep | null) => void;
    onSave: (change: Partial<TemplateContent>) => void;
}) {
    const { content, options } = edit;
    const { steps } = content;
    const number = (code: string) =>
        steps.findIndex((s) => s.code === code) + 1;
    const move = (from: number, to: number) => {
        const next = [...steps];
        next.splice(to, 0, ...next.splice(from, 1));
        onSave({ steps: next });
    };
    const remove = (code: string) =>
        onSave({
            steps: steps
                .filter((s) => s.code !== code)
                .map((s) => ({
                    ...s,
                    predecessors: s.predecessors.filter((p) => p !== code),
                })),
        });
    const condition = ({ condition: c }: TemplateStep) => {
        if (!c) return null;
        const [code, result] = c.field.split('.');
        const label = result
            ? `Ergebnis von «${steps.find((s) => s.code === code)?.title ?? code}»`
            : (content.fields.find((f) => f.key === c.field)?.label ?? c.field);
        const value =
            { approved: 'genehmigt', rejected: 'abgelehnt' }[c.value] ??
            c.value;

        return `nur wenn ${label} ${OPERATORS[c.op] ?? c.op} ${value}`;
    };

    return (
        <div className="flex flex-col items-start gap-4">
            {steps.length > 0 ? (
                <Table scrollLabel="Schritte der Vorlage">
                    <TableHeader>
                        <TableRow>
                            <TableHead numeric>Nr.</TableHead>
                            <TableHead>Schritt</TableHead>
                            <TableHead>Verantwortlich</TableHead>
                            <TableHead>Frist</TableHead>
                            <TableHead>Erst nach</TableHead>
                            <TableHead>Quelle</TableHead>
                            {canEdit ? <TableHead>Bearbeiten</TableHead> : null}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {steps.map((step, index) => {
                            const operation = options.operations.find(
                                (o) => o.key === step.operation,
                            );

                            return (
                                <TableRow key={step.code}>
                                    <TableCell numeric>{index + 1}</TableCell>
                                    <TableCell className="min-w-64">
                                        <span className="font-medium">
                                            {step.title}
                                        </span>
                                        <span className="block text-sm text-muted-foreground">
                                            {operation
                                                ? `Aufruf an EduKSX-${operation.module}: ${operation.title}`
                                                : typeLabel(step)}
                                            {step.automatic
                                                ? ', automatisch'
                                                : ''}
                                        </span>
                                        {[
                                            condition(step),
                                            step.options.length > 0
                                                ? `Wahl: ${step.options.join(', ')}`
                                                : null,
                                            step.form_fields?.length
                                                ? `Felder: ${step.form_fields.map((f) => f.label).join(', ')}`
                                                : null,
                                            step.sub_template
                                                ? `startet «${options.templates[step.sub_template] ?? step.sub_template}»`
                                                : null,
                                            Object.entries(step.parameters)
                                                .map(
                                                    ([k, v]) =>
                                                        `${fieldLabel(k)}: ${v}`,
                                                )
                                                .join(', ') || null,
                                        ]
                                            .filter((line) => line !== null)
                                            .map((line) => (
                                                <span
                                                    key={line}
                                                    className="block text-xs wrap-anywhere text-muted-foreground"
                                                >
                                                    {line}
                                                </span>
                                            ))}
                                    </TableCell>
                                    <TableCell>
                                        <FunctionBadge
                                            code={step.role}
                                            functions={options.functions}
                                        />
                                        {[
                                            step.responsibility_number
                                                ? `Funktionendiagramm ${step.responsibility_number}`
                                                : null,
                                            step.approval_roles.length > 0
                                                ? `Zustimmung: ${step.approval_roles.join(', ')}`
                                                : null,
                                            step.informed.length > 0
                                                ? `informiert: ${step.informed.join(', ')}`
                                                : null,
                                        ]
                                            .filter((line) => line !== null)
                                            .map((line) => (
                                                <span
                                                    key={line}
                                                    className="block text-xs text-muted-foreground"
                                                >
                                                    {line}
                                                </span>
                                            ))}
                                    </TableCell>
                                    <TableCell className="min-w-32">
                                        {offset(step.offset_days)}
                                        {step.deadline_type ===
                                        'internal' ? null : (
                                            <span className="block text-xs text-muted-foreground">
                                                {
                                                    DEADLINE_TYPES[
                                                        step.deadline_type
                                                    ]
                                                }
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        {step.predecessors
                                            .map(number)
                                            .join(', ')}
                                    </TableCell>
                                    <TableCell className="min-w-48 text-sm">
                                        <SourceText
                                            text={step.source}
                                            sources={options.sources}
                                        />
                                    </TableCell>
                                    {canEdit ? (
                                        <TableCell>
                                            <span className="flex gap-1">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    aria-label={`«${step.title}» ändern`}
                                                    onClick={() => onEdit(step)}
                                                >
                                                    Ändern
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    aria-label={`«${step.title}» nach oben`}
                                                    disabled={index === 0}
                                                    onClick={() =>
                                                        move(index, index - 1)
                                                    }
                                                >
                                                    ↑
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    aria-label={`«${step.title}» nach unten`}
                                                    disabled={
                                                        index ===
                                                        steps.length - 1
                                                    }
                                                    onClick={() =>
                                                        move(index, index + 1)
                                                    }
                                                >
                                                    ↓
                                                </Button>
                                                <DeleteButton
                                                    size="sm"
                                                    iconOnly
                                                    itemKind="Schritt"
                                                    itemName={step.title}
                                                    consequence="Laufende Abläufe behalten den Schritt."
                                                    onDelete={() =>
                                                        remove(step.code)
                                                    }
                                                />
                                            </span>
                                        </TableCell>
                                    ) : null}
                                </TableRow>
                            );
                        })}
                    </TableBody>
                </Table>
            ) : (
                <Nothing title="Noch keine Schritte" />
            )}
            {canEdit ? (
                <Button variant="outline" onClick={() => onEdit(null)}>
                    Schritt hinzufügen
                </Button>
            ) : null}
        </div>
    );
}

const FIELD_TYPE: Record<string, string> = {
    text: 'Text',
    number: 'Zahl',
    date: 'Datum',
    choice: 'Auswahl',
};

function FieldList({
    label,
    fields,
    prefix = '',
    fixed = [],
    canEdit,
    onEdit,
    onSave,
}: {
    label: string;
    fields: TemplateField[];
    /** Kürzel des Schritts vor dem Platzhalter */
    prefix?: string;
    /** Felder, die es immer braucht */
    fixed?: string[];
    canEdit: boolean;
    onEdit: (field: TemplateField | null) => void;
    onSave: (fields: TemplateField[]) => void;
}) {
    return (
        <div className="flex flex-col items-start gap-4">
            {fields.length > 0 ? (
                <Table scrollLabel={label}>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Bezeichnung</TableHead>
                            <TableHead>Platzhalter</TableHead>
                            <TableHead>Art</TableHead>
                            {canEdit ? <TableHead>Bearbeiten</TableHead> : null}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {fields.map((field) => (
                            <TableRow key={field.key}>
                                <TableCell>
                                    {field.label}{' '}
                                    {field.required ? (
                                        <Badge variant="outline">Pflicht</Badge>
                                    ) : null}
                                </TableCell>
                                <TableCell>
                                    <code>{`{${prefix}${field.key}}`}</code>
                                </TableCell>
                                <TableCell>
                                    {FIELD_TYPE[field.type]}
                                    {field.options.length > 0 ? (
                                        <span className="block text-xs text-muted-foreground">
                                            {field.options.join(', ')}
                                        </span>
                                    ) : null}
                                </TableCell>
                                {canEdit ? (
                                    <TableCell>
                                        <span className="flex gap-1">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                aria-label={`«${field.label}» ändern`}
                                                onClick={() => onEdit(field)}
                                            >
                                                Ändern
                                            </Button>
                                            {fixed.includes(
                                                field.key,
                                            ) ? null : (
                                                <DeleteButton
                                                    size="sm"
                                                    iconOnly
                                                    itemKind="Angabe"
                                                    itemName={field.label}
                                                    onDelete={() =>
                                                        onSave(
                                                            fields.filter(
                                                                (f) =>
                                                                    f !== field,
                                                            ),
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
            ) : (
                <Nothing title="Noch keine Felder" />
            )}
            {canEdit ? (
                <Button variant="outline" onClick={() => onEdit(null)}>
                    {prefix ? 'Feld' : 'Angabe'} hinzufügen
                </Button>
            ) : null}
        </div>
    );
}

function ProcessSheet({
    template,
    options,
    reviews,
    canSteer,
    onOpen,
}: {
    template: Detail;
    options: EditorOptions;
    reviews: Review[];
    canSteer: boolean;
    onOpen: (form: FormSpec) => void;
}) {
    const { review } = template;
    const editSheet = () =>
        onOpen({
            title: 'Prozessblatt bearbeiten',
            description: 'Diese Angaben ergeben keine neue Version.',
            url: `/vorlagen/${template.code}/prozessblatt`,
            method: 'put',
            submit: 'Speichern',
            size: 'lg',
            fields: [
                { name: 'title', label: 'Name', required: true },
                { name: 'template_group', label: 'Gruppe', required: true },
                {
                    name: 'description',
                    label: 'Beschreibung',
                    type: 'textarea',
                },
                { name: 'process_number', label: 'Prozessnummer' },
                {
                    name: 'process_category',
                    label: 'Kategorie',
                    type: 'select',
                    required: true,
                    options: entries(options.categories),
                },
                {
                    name: 'protection_need',
                    label: 'Schutzbedarf',
                    type: 'select',
                    required: true,
                    options: entries(options.protection),
                },
                {
                    name: 'review_interval_months',
                    label: 'Reviewintervall',
                    type: 'select',
                    options: INTERVALS,
                },
                { name: 'valid_from', label: 'Gültig ab', type: 'date' },
                { name: 'valid_until', label: 'Gültig bis', type: 'date' },
                {
                    name: 'process_documents',
                    label: 'Prozessdokumente',
                    type: 'textarea',
                    hint: 'Reglemente, Weisungen, Hilfsmittel',
                },
            ],
            initial: {
                title: template.title,
                template_group: template.group,
                description: template.description ?? '',
                process_number: template.process_number ?? '',
                process_category: template.process_category,
                protection_need: template.protection_need,
                review_interval_months: review.interval ?? '',
                valid_from: template.valid_from ?? '',
                valid_until: template.valid_until ?? '',
                process_documents: template.process_documents ?? '',
            },
            payload: (values) => ({
                ...values,
                lock_version: template.lock_version,
            }),
        });

    return (
        <div className="flex flex-col gap-6">
            <Facts
                items={[
                    {
                        label: 'Prozessnummer',
                        value: template.process_number ?? '–',
                    },
                    { label: 'Gruppe', value: template.group },
                    {
                        label: 'Kategorie',
                        value: options.categories[template.process_category],
                    },
                    {
                        label: 'Schutzbedarf',
                        value: options.protection[template.protection_need],
                    },
                    {
                        label: 'Gültig',
                        value:
                            [
                                template.valid_from
                                    ? `ab ${day(template.valid_from)}`
                                    : '',
                                template.valid_until
                                    ? `bis ${day(template.valid_until)}`
                                    : '',
                            ]
                                .join(' ')
                                .trim() || 'ohne Einschränkung',
                    },
                    {
                        label: 'Prozessdokumente',
                        value: template.process_documents ?? '–',
                    },
                    {
                        label: 'Freigegeben',
                        value: template.released_on
                            ? `${day(template.released_on)}${template.released_by ? `, ${template.released_by}` : ''}`
                            : 'noch nie',
                    },
                    {
                        label: 'Review',
                        value: (
                            <>
                                <ReviewBadge review={review} />{' '}
                                {review.last
                                    ? `zuletzt ${day(review.last)}`
                                    : 'noch keines'}
                                {review.next
                                    ? `, nächstes ${day(review.next)}`
                                    : ''}
                                {review.reason ? (
                                    <span className="block text-muted-foreground">
                                        {review.reason}
                                    </span>
                                ) : null}
                            </>
                        ),
                    },
                ]}
            />
            {canSteer ? (
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" onClick={editSheet}>
                        Prozessblatt bearbeiten
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() =>
                            onOpen(reviewForm(template.code, template.title))
                        }
                    >
                        Review erfassen
                    </Button>
                </div>
            ) : null}
            <Section title="Erfasste Reviews">
                {reviews.length > 0 ? (
                    <ul className="flex flex-col gap-2 text-sm">
                        {reviews.map((r) => (
                            <li key={r.id}>
                                <span className="tabular-nums">
                                    {day(r.reviewed_on)}
                                </span>{' '}
                                {r.outcome === 'unchanged'
                                    ? 'Die Vorlage stimmt'
                                    : 'Anpassung nötig'}
                                {r.remark ? `: ${r.remark}` : ''}
                                {r.occasion ? (
                                    <span className="block text-muted-foreground">
                                        Anlass: {r.occasion}
                                    </span>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Noch keine erfasst.
                    </p>
                )}
            </Section>
        </div>
    );
}

function Versions({
    url,
    template,
    versions,
    comparison,
    localChanges,
}: {
    url: string;
    template: Detail;
    versions: Version[];
    comparison: { from: string; to: string; choices: Option[]; diff: Diff };
    localChanges: Diff | null;
}) {
    const compare = (from: string, to: string) =>
        router.get(
            url,
            { von: from, nach: to },
            {
                only: ['comparison'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    const choices = comparison.choices.map((c) => (
        <option key={c.value} value={c.value}>
            {c.label}
        </option>
    ));

    return (
        <div className="flex flex-col gap-6">
            {versions.length > 0 ? (
                <Table scrollLabel="Versionen">
                    <TableHeader>
                        <TableRow>
                            <TableHead numeric>Version</TableHead>
                            <TableHead>Freigegeben</TableHead>
                            <TableHead>Änderung</TableHead>
                            <TableHead numeric>Schritte</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {versions.map((v) => (
                            <TableRow key={v.version}>
                                <TableCell numeric>{v.version}</TableCell>
                                <TableCell>
                                    {day(v.released_on)}
                                    {v.released_by ? (
                                        <span className="block text-sm text-muted-foreground">
                                            {v.released_by}
                                        </span>
                                    ) : null}
                                </TableCell>
                                <TableCell className="min-w-64">
                                    {v.reason}
                                </TableCell>
                                <TableCell numeric>{v.steps}</TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            ) : (
                <Nothing title="Noch nie freigegeben" />
            )}
            <Section title="Fassungen vergleichen">
                <div className="flex flex-wrap gap-4">
                    <Field label="Von">
                        <NativeSelect
                            value={comparison.from}
                            onChange={(e) =>
                                compare(e.target.value, comparison.to)
                            }
                        >
                            {choices}
                        </NativeSelect>
                    </Field>
                    <Field label="Nach">
                        <NativeSelect
                            value={comparison.to}
                            onChange={(e) =>
                                compare(comparison.from, e.target.value)
                            }
                        >
                            {choices}
                        </NativeSelect>
                    </Field>
                </div>
                <DiffList diff={comparison.diff} />
            </Section>
            {localChanges ? (
                <Section
                    title="Anpassungen gegenüber dem EduKSX-Standard"
                    description={`Übernommen aus der Bibliothek, Standardversion ${template.origin_version}.`}
                >
                    {isEmptyDiff(localChanges) ? (
                        <p className="text-sm text-muted-foreground">
                            Keine lokalen Anpassungen.
                        </p>
                    ) : (
                        <DiffList diff={localChanges} />
                    )}
                </Section>
            ) : null}
        </div>
    );
}

function StatisticsCard({
    url,
    period,
    minimum,
    figures,
}: Statistics & { url: string }) {
    return (
        <Card>
            <CardHeader
                title="Kennzahlen"
                description={`${day(period.from)} bis ${day(period.to)}, ganze Schule. Sie zeigen, ob Fristen und Umfang der Vorlage passen.`}
            />
            <CardContent className="flex flex-col items-start gap-4">
                <ViewLinks
                    label="Zeitraum"
                    links={[
                        {
                            href: url,
                            label: 'Letzte 12 Monate',
                            current: period.key === '12-monate',
                        },
                        {
                            href: `${url}?zeitraum=vorjahr`,
                            label: `Jahr ${Number(day(period.to).slice(-4)) - (period.key === 'vorjahr' ? 0 : 1)}`,
                            current: period.key === 'vorjahr',
                        },
                    ]}
                />
                {figures ? (
                    <Facts
                        items={[
                            {
                                label: 'Abgeschlossen',
                                value: plural(
                                    figures.completed,
                                    'Ablauf',
                                    'Abläufe',
                                ),
                            },
                            {
                                label: 'Abgebrochen',
                                value: plural(
                                    figures.cancelled,
                                    'Ablauf',
                                    'Abläufe',
                                ),
                            },
                            {
                                label: 'Mittlere Dauer (Median)',
                                value: plural(
                                    figures.median_days,
                                    'Tag',
                                    'Tage',
                                ),
                            },
                            {
                                label: 'Alle Schritte fristgerecht',
                                value: `${figures.on_time_percent} % der abgeschlossenen Abläufe`,
                            },
                        ]}
                    />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Zu wenige Abläufe: Werte erscheinen ab {minimum}{' '}
                        abgeschlossenen Abläufen im Zeitraum, damit sich
                        einzelne Fälle nicht erkennen lassen.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
