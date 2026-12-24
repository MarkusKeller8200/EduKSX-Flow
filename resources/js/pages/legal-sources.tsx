import { usePage } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    Metric,
    SearchField,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
import { Nothing, Section } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import SourceText from '@/components/source-text';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { day, matches, plural } from '@/lib/format';
import { entries } from '@/lib/template-forms';
import type { SharedProps } from '@/types/shared';

type Codex = {
    number?: string;
    version?: string;
    published_on?: string;
    url?: string;
    kind?: string;
} | null;
type Source = {
    id: string;
    code: string;
    title: string;
    url: string | null;
    codex: Codex;
    steps: number;
    templates: string[];
    to_verify: number;
    outdated: string[];
};
type Usage = {
    template: string;
    template_title: string;
    code: string;
    title: string;
    source: string;
};
type Change = {
    id: string;
    code: string;
    type: string;
    valid_from: string | null;
    remark: string | null;
    reported_on: string;
};

const TO_VERIFY = 'ZU PRÜFEN';

export default function LegalSources({
    sources,
    steps,
    changes,
    change_types,
}: {
    sources: Source[];
    steps: Usage[];
    changes: Change[];
    change_types: Record<string, string>;
}) {
    const { auth } = usePage<SharedProps>().props;
    const steering = auth?.can.steering ?? false;
    const [query, setQuery] = useState('');
    const [form, setForm] = useState<FormSpec | null>(null);
    const open = steps.filter(
        (s) => s.source === '' || s.source.includes(TO_VERIFY),
    );
    const outdated = sources.filter((s) => s.outdated.length > 0);
    const editSource = (source: Source | null) =>
        setForm({
            title: source ? 'Quelle bearbeiten' : 'Quelle erfassen',
            url: `/rechtsgrundlagen${source ? `/${source.id}` : ''}`,
            method: source ? 'put' : 'post',
            submit: 'Speichern',
            fields: [
                {
                    name: 'code',
                    label: 'Kürzel',
                    required: true,
                    hint: 'So steht die Quelle in den Schritten, z. B. LPVO.',
                },
                { name: 'title', label: 'Titel', required: true },
                {
                    name: 'url',
                    label: 'Adresse',
                    placeholder: 'https://…',
                },
            ],
            initial: {
                code: source?.code ?? '',
                title: source?.title ?? '',
                url: source?.url ?? '',
            },
        });
    const report = (source: Source, remark = '') =>
        setForm({
            title: `Änderung bei ${source.code} melden`,
            description:
                'Bei allen Vorlagen, die sich darauf stützen, wird das Review fällig. Laufende Abläufe ändern sich nicht.',
            url: `/rechtsgrundlagen/${source.id}/aenderung`,
            submit: 'Melden',
            fields: [
                {
                    name: 'type',
                    label: 'Was hat sich geändert?',
                    type: 'select',
                    required: true,
                    options: entries(change_types),
                },
                { name: 'valid_from', label: 'Gültig ab', type: 'date' },
                {
                    name: 'passage',
                    label: 'Nur dieser Paragraf',
                    placeholder: 'z. B. § 18',
                    hint: 'Leer: alle Schritte, die die Quelle nennen.',
                },
                { name: 'remark', label: 'Bemerkung', type: 'textarea' },
            ],
            initial: { type: 'new_version', remark },
        });

    return (
        <AppLayout
            title="Rechtsgrundlagen"
            description="Welche Abläufe stützen sich auf welche Quelle? Erlasse und Fassungen führt EduKSX-Codex, Flow speichert nur den Verweis."
            actions={
                steering ? (
                    <Button onClick={() => editSource(null)}>
                        Quelle erfassen
                    </Button>
                ) : null
            }
        >
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Metric label="Quellen" value={sources.length} />
                <Metric
                    label="Schritte ohne geprüfte Quelle"
                    value={open.length}
                />
                <Metric label="Neue Fassungen" value={outdated.length} />
                <Metric label="Gemeldete Änderungen" value={changes.length} />
            </div>
            {outdated.length > 0 ? (
                <Section
                    title="Neue Fassungen aus EduKSX-Codex"
                    description="Nach dem letzten Review der genannten Vorlagen publiziert."
                >
                    {outdated.map((s) => (
                        <Alert
                            key={s.id}
                            variant="warning"
                            title={`${s.code}: ${s.codex?.version}, publiziert ${day(s.codex?.published_on)}`}
                        >
                            <p>{s.outdated.join('; ')}</p>
                            {steering ? (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    className="mt-2"
                                    onClick={() =>
                                        report(s, s.codex?.version ?? '')
                                    }
                                >
                                    Reviews auslösen
                                </Button>
                            ) : null}
                        </Alert>
                    ))}
                </Section>
            ) : null}
            <Section title="Von der Quelle zum Schritt">
                <SearchField
                    aria-label="Schritte nach Quelle suchen"
                    placeholder="z. B. GG § 18 oder UVG"
                    value={query}
                    onValueChange={setQuery}
                />
                {query.trim() === '' ? null : (
                    <UsageList
                        steps={steps.filter((s) => matches(query, s.source))}
                        sources={sources}
                    />
                )}
            </Section>
            <Section title="Quellen">
                <Table scrollLabel="Quellen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Kürzel</TableHead>
                            <TableHead>Titel</TableHead>
                            <TableHead>Fassung in Codex</TableHead>
                            <TableHead>Verwendet</TableHead>
                            {steering ? <TableHead>Aktion</TableHead> : null}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {sources.map((s) => (
                            <TableRow key={s.id}>
                                <TableCell className="font-medium">
                                    {s.code}
                                </TableCell>
                                <TableCell className="min-w-56">
                                    {s.url ? (
                                        <TextLink href={s.url} external>
                                            {s.title}
                                        </TextLink>
                                    ) : (
                                        s.title
                                    )}
                                </TableCell>
                                <TableCell>
                                    <CodexVersion codex={s.codex} />
                                </TableCell>
                                <TableCell className="min-w-48">
                                    {s.steps > 0 ? (
                                        <details className="text-sm">
                                            <summary className="cursor-pointer">
                                                {plural(
                                                    s.steps,
                                                    'Schritt',
                                                    'Schritte',
                                                )}
                                            </summary>
                                            {s.templates.join('; ')}
                                        </details>
                                    ) : (
                                        <span className="text-muted-foreground">
                                            nicht verwendet
                                        </span>
                                    )}
                                    {s.to_verify > 0 ? (
                                        <Badge variant="warning">
                                            {s.to_verify} zu prüfen
                                        </Badge>
                                    ) : null}
                                </TableCell>
                                {steering ? (
                                    <TableCell>
                                        <span className="flex flex-wrap gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                aria-label={`${s.code} bearbeiten`}
                                                onClick={() => editSource(s)}
                                            >
                                                Ändern
                                            </Button>
                                            {s.steps > 0 ? (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    aria-label={`Änderung bei ${s.code} melden`}
                                                    onClick={() => report(s)}
                                                >
                                                    Änderung melden
                                                </Button>
                                            ) : null}
                                        </span>
                                    </TableCell>
                                ) : null}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Section>
            <Section title={`Ohne geprüfte Quelle (${open.length})`}>
                <UsageList steps={open} sources={sources} />
            </Section>
            <Section title="Gemeldete Änderungen">
                {changes.length > 0 ? (
                    <ul className="flex flex-col gap-2 text-sm">
                        {changes.map((c) => (
                            <li key={c.id}>
                                <span className="tabular-nums">
                                    {day(c.reported_on)}
                                </span>{' '}
                                <strong>{c.code}</strong>: {c.type}
                                {c.valid_from ? ` ab ${day(c.valid_from)}` : ''}
                                {c.remark ? `. ${c.remark}` : ''}
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="text-sm text-muted-foreground">Keine.</p>
                )}
            </Section>
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

function CodexVersion({ codex }: { codex: Codex }) {
    if (!codex?.version) {
        return (
            <span className="text-sm text-muted-foreground">
                {codex?.kind === 'intern' ? 'schuleigen' : 'nicht erfasst'}
            </span>
        );
    }

    return (
        <>
            {codex.url ? (
                <TextLink href={codex.url} external>
                    {codex.version}
                </TextLink>
            ) : (
                codex.version
            )}
            <span className="block text-xs text-muted-foreground">
                {codex.number}
                {codex.published_on
                    ? `, publiziert ${day(codex.published_on)}`
                    : ''}
            </span>
        </>
    );
}

/** Schritte nach Vorlage; lange Listen bleiben zugeklappt. */
function UsageList({ steps, sources }: { steps: Usage[]; sources: Source[] }) {
    if (steps.length === 0) return <Nothing title="Keine Schritte gefunden" />;
    const templates = [...new Set(steps.map((s) => s.template))];

    return (
        <ul className="flex flex-col gap-2 text-sm">
            {templates.map((code) => {
                const own = steps.filter((s) => s.template === code);

                return (
                    <li key={code}>
                        <details open={templates.length <= 3}>
                            <summary className="cursor-pointer">
                                {own[0].template_title} (
                                {plural(own.length, 'Schritt', 'Schritte')})
                            </summary>
                            <ul className="mt-1 mb-2 ml-4 flex flex-col gap-1">
                                {own.map((s) => (
                                    <li key={s.code}>
                                        {s.title}
                                        <span className="block text-muted-foreground">
                                            <SourceText
                                                text={s.source}
                                                sources={sources}
                                            />
                                        </span>
                                    </li>
                                ))}
                                <li>
                                    <TextLink href={`/vorlagen/${code}`}>
                                        Vorlage öffnen
                                    </TextLink>
                                </li>
                            </ul>
                        </details>
                    </li>
                );
            })}
        </ul>
    );
}
