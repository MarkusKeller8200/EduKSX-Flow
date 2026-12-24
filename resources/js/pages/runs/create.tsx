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
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import { useEffect, useState } from 'react';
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

function StartForm({ template }: { template: Selected }) {
    const form = useForm<{
        template: string;
        context: Record<string, Value>;
        site: string;
        confirm_duplicate: boolean;
    }>({
        template: template.code,
        context: template.defaults,
        site: template.sites.default,
        confirm_duplicate: false,
    });
    const errors = form.errors as Record<string, string | undefined>;
    const { context } = form.data;
    const [preview, setPreview] = useState<Preview | null>(null);

    // Vorschau kurz nach der letzten Eingabe; eine ältere Antwort überschreibt keine neuere
    useEffect(() => {
        let current = true;
        const timer = setTimeout(() => {
            void postJson<Preview>(`/ablaeufe/neu/${template.code}/vorschau`, {
                context,
            }).then((result) => {
                if (current && result.ok) setPreview(result.data);
            });
        }, 300);

        return () => {
            current = false;
            clearTimeout(timer);
        };
    }, [template.code, context]);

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
                            form.post('/ablaeufe', { preserveScroll: true });
                        }}
                    >
                        <div className="grid gap-4 sm:grid-cols-2">
                            {template.fields.map((f) => (
                                <FormControl
                                    key={f.key}
                                    field={startField(f)}
                                    value={context[f.key]}
                                    error={errors[f.key]}
                                    onChange={(value) =>
                                        form.setData('context', {
                                            ...context,
                                            [f.key]: value,
                                        })
                                    }
                                />
                            ))}
                            {template.sites.options.length > 0 ||
                            template.sites.required ? (
                                <FormControl
                                    field={siteField(template.sites)}
                                    value={form.data.site}
                                    error={errors.site}
                                    onChange={(value) =>
                                        form.setData('site', String(value))
                                    }
                                />
                            ) : null}
                        </div>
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
                        {preview?.late ? (
                            <Alert variant="warning">
                                Einzelne Fristen liegen schon in der
                                Vergangenheit. Diese Schritte sind ab Start
                                überfällig.
                            </Alert>
                        ) : null}
                        {preview?.duplicate ? (
                            <Alert
                                variant="warning"
                                title="Diesen Ablauf gibt es schon"
                            >
                                Gleiche Bezeichnung und gleicher Stichtag wie{' '}
                                <TextLink
                                    href={`/ablaeufe/${preview.duplicate.id}`}
                                >
                                    {preview.duplicate.number}
                                </TextLink>
                                .
                                <Checkbox
                                    className="mt-2"
                                    label="Trotzdem einen weiteren starten"
                                    checked={form.data.confirm_duplicate}
                                    onChange={(e) =>
                                        form.setData(
                                            'confirm_duplicate',
                                            e.target.checked,
                                        )
                                    }
                                />
                            </Alert>
                        ) : null}
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="submit"
                                loading={form.processing}
                                disabled={
                                    preview?.duplicate != null &&
                                    !form.data.confirm_duplicate
                                }
                            >
                                Ablauf starten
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
            {preview ? (
                <Section title="Vorschau">
                    <PreviewTable steps={preview.steps} />
                </Section>
            ) : null}
        </>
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
