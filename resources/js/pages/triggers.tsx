import { usePage } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing, Section } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormField, FormSpec, Values } from '@/components/form-dialog';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import type { TemplateField } from '@/types/flow';
import type { SharedProps } from '@/types/shared';

type Event = {
    key: string;
    title: string;
    type: string;
    module: string;
    fields: (Pick<TemplateField, 'key' | 'label' | 'type'> & {
        options?: string[];
    })[];
    templates: { code: string; title: string }[];
};
type LogEntry = {
    id: number;
    day: string;
    source: string;
    template: string | null;
    outcome: string;
    text: string;
    run_id: string | null;
};

const OUTCOMES: Record<string, [string, BadgeVariant]> = {
    started: ['gestartet', 'success'],
    duplicate: ['schon vorhanden', 'secondary'],
    no_template: ['nichts gestartet', 'outline'],
};

export default function Triggers({
    simulation,
    events,
    triggers,
    log,
}: {
    simulation: boolean;
    events: Event[];
    triggers: { code: string; title: string; status: string; text: string }[];
    log: LogEntry[];
}) {
    const { auth } = usePage<SharedProps>().props;
    const canFire = simulation && (auth?.can['triggers.fire'] ?? false);
    const [form, setForm] = useState<FormSpec | null>(null);
    const fire = (event: Event) =>
        setForm({
            title: event.title,
            description: `So, als hätte EduKSX-${event.module} das Ereignis gemeldet. Nur in der Simulation.`,
            url: `/ausloeser/${event.key}`,
            submit: 'Auslösen',
            fields: event.fields.map((f): FormField => ({
                name: f.key,
                label: f.label,
                type: f.type === 'choice' ? 'select' : f.type,
                options: f.options?.map((o) => ({ value: o, label: o })),
            })),
            payload: (values: Values) => ({
                data: Object.fromEntries(
                    Object.entries(values).map(([k, v]) => [k, String(v)]),
                ),
            }),
            errorPrefix: 'data.',
        });

    return (
        <AppLayout
            title="Auslöser"
            description="Freigegebene Vorlagen starten von selbst, wenn ein Modul ein Ereignis meldet, ein Termin ansteht oder ein anderer Ablauf endet."
        >
            <Section title="Automatische Starts">
                {triggers.length > 0 ? (
                    <Table scrollLabel="Automatische Starts">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Vorlage</TableHead>
                                <TableHead>Startet bei</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {triggers.map((t) => (
                                <TableRow key={t.code + t.text}>
                                    <TableCell>
                                        <TextLink href={`/vorlagen/${t.code}`}>
                                            {t.title}
                                        </TextLink>{' '}
                                        {t.status === 'draft' ? (
                                            <Badge variant="warning">
                                                Entwurf, startet nicht
                                            </Badge>
                                        ) : null}
                                    </TableCell>
                                    <TableCell>{t.text}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                ) : (
                    <Nothing title="Keine Vorlage startet automatisch" />
                )}
            </Section>
            <Section title="Ereignisse der Module">
                {canFire ? (
                    <Alert variant="info">
                        Simulation: Ereignisse lassen sich hier von Hand
                        auslösen.
                    </Alert>
                ) : null}
                <Table scrollLabel="Ereignisse der Module">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Ereignis</TableHead>
                            <TableHead>Modul</TableHead>
                            <TableHead>Startet</TableHead>
                            {canFire ? <TableHead>Simulation</TableHead> : null}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {events.map((e) => (
                            <TableRow key={e.key}>
                                <TableCell>
                                    {e.title}
                                    <code className="block text-xs text-muted-foreground">
                                        {e.key}
                                    </code>
                                </TableCell>
                                <TableCell>EduKSX-{e.module}</TableCell>
                                <TableCell>
                                    {e.templates.map((t) => (
                                        <span key={t.code} className="block">
                                            <TextLink
                                                href={`/vorlagen/${t.code}`}
                                            >
                                                {t.title}
                                            </TextLink>
                                        </span>
                                    ))}
                                    {e.templates.length === 0 ? (
                                        <span className="text-muted-foreground">
                                            nichts
                                        </span>
                                    ) : null}
                                </TableCell>
                                {canFire ? (
                                    <TableCell>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`«${e.title}» auslösen`}
                                            onClick={() => fire(e)}
                                        >
                                            Auslösen
                                        </Button>
                                    </TableCell>
                                ) : null}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Section>
            <Section title="Auslöseprotokoll">
                {log.length > 0 ? (
                    <Table scrollLabel="Auslöseprotokoll">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Tag</TableHead>
                                <TableHead>Quelle</TableHead>
                                <TableHead>Vorlage</TableHead>
                                <TableHead>Ergebnis</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {log.map((entry) => {
                                const [label, variant] = OUTCOMES[
                                    entry.outcome
                                ] ?? [entry.outcome, 'secondary'];

                                return (
                                    <TableRow key={entry.id}>
                                        <TableCell className="tabular-nums">
                                            {day(entry.day)}
                                        </TableCell>
                                        <TableCell>{entry.source}</TableCell>
                                        <TableCell>{entry.template}</TableCell>
                                        <TableCell>
                                            <Badge variant={variant}>
                                                {label}
                                            </Badge>
                                            <span className="block text-sm">
                                                {entry.run_id ? (
                                                    <TextLink
                                                        href={`/ablaeufe/${entry.run_id}`}
                                                    >
                                                        {entry.text}
                                                    </TextLink>
                                                ) : (
                                                    entry.text
                                                )}
                                            </span>
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                ) : (
                    <Nothing title="Noch nichts ausgelöst" />
                )}
            </Section>
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
