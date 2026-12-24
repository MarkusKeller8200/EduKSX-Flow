import { Link, router, useForm } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    buttonClasses,
    Card,
    CardContent,
    CardHeader,
    Checkbox,
    Combobox,
    Field,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { DueOn } from '@/components/badges';
import { Section } from '@/components/data-list';
import { FormControl } from '@/components/form-dialog';
import type { Value } from '@/components/form-dialog';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import { postJson } from '@/lib/post-json';
import { siteField } from '@/lib/site-field';
import { startField } from '@/lib/start-field';
import type { DeadlineType, SiteChoice, TemplateField } from '@/types/flow';

type Choice = {
    code: string;
    title: string;
    group: string;
    description: string | null;
    steps: number;
};
type Selected = {
    code: string;
    title: string;
    version: number;
    description: string | null;
    fields: TemplateField[];
    sites: SiteChoice;
    defaults: Record<string, Value>;
    dates: { id: string; title: string; occurs_on: string }[];
    max_entries: number;
};
type Preview = {
    steps: {
        code: string;
        title: string;
        role: string;
        due_on: string | null;
        deadline_type: DeadlineType;
        plan: 'planned' | 'dropped' | 'decided_later';
        condition: string;
        past: boolean;
        automatic: boolean;
    }[];
    late: boolean;
    duplicate: { id: string; number: string } | null;
};

const PLANS: Record<Preview['steps'][number]['plan'], [string, BadgeVariant]> =
    {
        planned: ['wird geplant', 'info'],
        dropped: ['entfällt', 'outline'],
        decided_later: ['entscheidet sich im Ablauf', 'secondary'],
    };

export default function CreateRun({
    templates,
    template,
}: {
    templates: Choice[];
    template: Selected | null;
}) {
    return (
        <AppLayout
            title="Ablauf starten"
            description="Vorlage wählen und Angaben erfassen. Die Fristen rechnen sich vom Stichtag aus."
        >
            <Field label="Vorlage" className="max-w-xl">
                <Combobox
                    options={templates.map((t) => ({
                        value: t.code,
                        label: t.title,
                        hint: t.group,
                    }))}
                    value={template?.code ?? null}
                    placeholder="Vorlage suchen"
                    onChange={(code) =>
                        router.visit(`/ablaeufe/neu${code ? `/${code}` : ''}`)
                    }
                />
            </Field>
            {template ? (
                <StartForm key={template.code} template={template} />
            ) : (
                <TemplateGroups templates={templates} />
            )}
        </AppLayout>
    );
}

function TemplateGroups({ templates }: { templates: Choice[] }) {
    const groups = [...new Set(templates.map((t) => t.group))];

    return groups.map((group) => (
        <Section key={group} title={group}>
            <ul className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                {templates
                    .filter((t) => t.group === group)
                    .map((t) => (
                        <li key={t.code}>
                            <Link
                                href={`/ablaeufe/neu/${t.code}`}
                                className="flex h-full flex-col gap-1 rounded-lg border border-border bg-card p-4 text-sm hover:bg-accent focus-visible:outline-2 focus-visible:outline-ring"
                            >
                                <span className="font-medium">{t.title}</span>
                                <span className="text-muted-foreground">
                                    {t.description}
                                </span>
                                <span className="mt-auto pt-1 text-xs text-muted-foreground">
                                    {t.steps} Schritte
                                </span>
                            </Link>
                        </li>
                    ))}
            </ul>
        </Section>
    ));
}

type Entry = {
    id: number;
    context: Record<string, Value>;
    confirm_duplicate: boolean;
};

function StartForm({ template }: { template: Selected }) {
    const form = useForm<{ entries: Entry[]; site: string }>({
        entries: [
            { id: 1, context: template.defaults, confirm_duplicate: false },
        ],
        site: template.sites.default,
    });
    const errors = form.errors as Record<string, string | undefined>;
    const { entries } = form.data;
    const several = entries.length > 1;
    const [previews, setPreviews] = useState<Record<number, Preview>>({});
    const [shownId, setShownId] = useState(1);
    const shown = entries.find((e) => e.id === shownId) ?? entries[0];
    const nameOf = (entry: Entry) =>
        String(entry.context.person || '') ||
        `Eintrag ${entries.indexOf(entry) + 1}`;
    const change = (id: number, part: Partial<Entry>) =>
        form.setData(
            'entries',
            entries.map((e) => (e.id === id ? { ...e, ...part } : e)),
        );
    // Reihenfolge und Fehler gehören zusammen: nach dem Entfernen stimmen die Nummern der Fehler nicht mehr
    const remove = (id: number) => {
        form.clearErrors();
        form.setData(
            'entries',
            entries.filter((e) => e.id !== id),
        );
    };
    // Die übrigen Angaben sind bei mehreren Personen meist gleich
    const add = () => {
        const last = entries[entries.length - 1];
        const id = Math.max(...entries.map((e) => e.id)) + 1;
        form.setData('entries', [
            ...entries,
            {
                id,
                context: { ...last.context, person: '' },
                confirm_duplicate: false,
            },
        ]);
        setShownId(id);
    };
    const submit = () => {
        form.transform((data) =>
            several
                ? {
                      template: template.code,
                      site: data.site,
                      entries: data.entries.map(
                          ({ context, confirm_duplicate }) => ({
                              context,
                              confirm_duplicate,
                          }),
                      ),
                  }
                : {
                      template: template.code,
                      site: data.site,
                      context: data.entries[0].context,
                      confirm_duplicate: data.entries[0].confirm_duplicate,
                  },
        );
        form.post(several ? '/ablaeufe/sammelstart' : '/ablaeufe', {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Card>
                <CardHeader
                    title={template.title}
                    description={template.description}
                />
                <CardContent>
                    <form
                        noValidate
                        className="flex flex-col gap-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            submit();
                        }}
                    >
                        {errors.entries ? (
                            <Alert variant="destructive" announce>
                                {errors.entries}
                            </Alert>
                        ) : null}
                        {entries.map((entry, index) => (
                            <EntryFields
                                key={entry.id}
                                template={template}
                                entry={entry}
                                title={
                                    several ? `Eintrag ${index + 1}` : undefined
                                }
                                preview={previews[entry.id]}
                                errorOf={(key) =>
                                    errors[
                                        several
                                            ? `entries.${index}.${key}`
                                            : key
                                    ]
                                }
                                onPreview={(preview) =>
                                    setPreviews((all) => ({
                                        ...all,
                                        [entry.id]: preview,
                                    }))
                                }
                                onChange={(part) => {
                                    change(entry.id, part);
                                    setShownId(entry.id);
                                }}
                                onRemove={
                                    several ? () => remove(entry.id) : undefined
                                }
                            />
                        ))}
                        {entries.length < template.max_entries ? (
                            <div>
                                <Button variant="outline" onClick={add}>
                                    Weiteren Ablauf hinzufügen
                                </Button>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Startet dieselbe Vorlage für mehrere
                                    Personen oder Geschäfte. Die übrigen Angaben
                                    werden übernommen.
                                </p>
                            </div>
                        ) : null}
                        {template.sites.options.length > 0 ||
                        template.sites.required ? (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FormControl
                                    field={siteField(template.sites)}
                                    value={form.data.site}
                                    error={errors.site}
                                    onChange={(value) =>
                                        form.setData('site', String(value))
                                    }
                                />
                            </div>
                        ) : null}
                        {template.dates.length > 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Termine aus EduKSX-Planner:{' '}
                                {template.dates.map((d, i) => (
                                    <span key={d.id}>
                                        {i > 0 ? ', ' : ''}
                                        <TextLink
                                            href={`/ablaeufe/neu/${template.code}?termin=${d.id}`}
                                        >
                                            {d.title} {day(d.occurs_on)}
                                        </TextLink>
                                    </span>
                                ))}
                            </p>
                        ) : null}
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="submit"
                                loading={form.processing}
                                disabled={entries.some(
                                    (e) =>
                                        previews[e.id]?.duplicate != null &&
                                        !e.confirm_duplicate,
                                )}
                            >
                                {several
                                    ? `${entries.length} Abläufe starten`
                                    : 'Ablauf starten'}
                            </Button>
                            <Link
                                href="/ablaeufe/neu"
                                className={buttonClasses({
                                    variant: 'outline',
                                })}
                            >
                                Andere Vorlage
                            </Link>
                        </div>
                    </form>
                </CardContent>
            </Card>
            {previews[shown.id] ? (
                <Section title="Vorschau">
                    {several ? (
                        <Field label="Vorschau für" className="max-w-xl">
                            <NativeSelect
                                value={String(shown.id)}
                                onChange={(e) =>
                                    setShownId(Number(e.target.value))
                                }
                            >
                                {entries.map((e) => (
                                    <option key={e.id} value={String(e.id)}>
                                        {nameOf(e)}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                    ) : null}
                    <PreviewTable steps={previews[shown.id].steps} />
                </Section>
            ) : null}
        </>
    );
}

/** Angaben zu einem Ablauf mit den Hinweisen aus seiner Vorschau. */
function EntryFields({
    template,
    entry,
    title,
    preview,
    errorOf,
    onPreview,
    onChange,
    onRemove,
}: {
    template: Selected;
    entry: Entry;
    title?: string;
    preview: Preview | undefined;
    errorOf: (key: string) => string | undefined;
    onPreview: (preview: Preview) => void;
    onChange: (part: Partial<Entry>) => void;
    onRemove?: () => void;
}) {
    const { context } = entry;
    const received = useEffectEvent(onPreview);
    const box = useRef<HTMLFieldSetElement>(null);

    // Ein neuer Eintrag beginnt beim Namen
    useEffect(() => {
        if (entry.id > 1) box.current?.querySelector('input')?.focus();
    }, [entry.id]);

    // Vorschau kurz nach der letzten Eingabe; eine ältere Antwort überschreibt keine neuere
    useEffect(() => {
        let current = true;
        const timer = setTimeout(() => {
            void postJson<Preview>(`/ablaeufe/neu/${template.code}/vorschau`, {
                context,
            }).then((result) => {
                if (current && result.ok && result.data) received(result.data);
            });
        }, 300);

        return () => {
            current = false;
            clearTimeout(timer);
        };
    }, [template.code, context]);

    const content = (
        <>
            <div className="grid items-start gap-4 sm:grid-cols-2">
                {template.fields.map((f) => (
                    <FormControl
                        key={f.key}
                        field={startField(f)}
                        value={context[f.key]}
                        error={errorOf(f.key)}
                        onChange={(value) =>
                            onChange({
                                context: { ...context, [f.key]: value },
                                // eine Bestätigung gilt nur für die Angaben, zu denen sie gegeben wurde
                                confirm_duplicate: false,
                            })
                        }
                    />
                ))}
            </div>
            {preview?.late ? (
                <Alert variant="warning">
                    Einzelne Fristen liegen schon in der Vergangenheit. Diese
                    Schritte sind ab Start überfällig.
                </Alert>
            ) : null}
            {preview?.duplicate ? (
                <Alert variant="warning" title="Diesen Ablauf gibt es schon">
                    Gleiche Bezeichnung und gleicher Stichtag wie{' '}
                    <TextLink href={`/ablaeufe/${preview.duplicate.id}`}>
                        {preview.duplicate.number}
                    </TextLink>
                    .
                    <Checkbox
                        className="mt-2"
                        label="Trotzdem einen weiteren starten"
                        checked={entry.confirm_duplicate}
                        onChange={(e) =>
                            onChange({ confirm_duplicate: e.target.checked })
                        }
                    />
                </Alert>
            ) : null}
        </>
    );

    return title ? (
        <fieldset
            ref={box}
            className="flex flex-col gap-4 rounded-lg border border-border p-4"
        >
            <legend className="px-1 font-medium">{title}</legend>
            {content}
            <div>
                <Button
                    size="sm"
                    variant="outline"
                    aria-label={`${title} entfernen`}
                    onClick={onRemove}
                >
                    Entfernen
                </Button>
            </div>
        </fieldset>
    ) : (
        content
    );
}

function PreviewTable({ steps }: { steps: Preview['steps'] }) {
    return (
        <Table scrollLabel="Vorschau der Schritte">
            <TableHeader>
                <TableRow>
                    <TableHead numeric>Nr.</TableHead>
                    <TableHead>Schritt</TableHead>
                    <TableHead>Zuständig</TableHead>
                    <TableHead>Frist</TableHead>
                    <TableHead>Plan</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {steps.map((s, index) => {
                    const [label, variant] = PLANS[s.plan];

                    return (
                        <TableRow
                            key={s.code}
                            className={
                                s.plan === 'dropped'
                                    ? 'text-muted-foreground'
                                    : undefined
                            }
                        >
                            <TableCell numeric>{index + 1}</TableCell>
                            <TableCell className="min-w-56">
                                {s.title}
                                {s.automatic ? (
                                    <span className="block text-xs text-muted-foreground">
                                        automatisch
                                    </span>
                                ) : null}
                            </TableCell>
                            <TableCell>{s.role}</TableCell>
                            <TableCell>
                                <DueOn {...s} />
                                {s.past ? (
                                    <Badge variant="warning">
                                        schon vorbei
                                    </Badge>
                                ) : null}
                            </TableCell>
                            <TableCell>
                                <Badge variant={variant}>{label}</Badge>
                                {s.plan !== 'planned' && s.condition ? (
                                    <span className="block text-xs text-muted-foreground">
                                        nur wenn {s.condition}
                                    </span>
                                ) : null}
                            </TableCell>
                        </TableRow>
                    );
                })}
            </TableBody>
        </Table>
    );
}
