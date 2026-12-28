import { Link, usePage } from '@inertiajs/react';
import { Badge, Button, SearchField } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing, Section } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import {
    FindingBadges,
    ReviewBadge,
    TemplateBadge,
} from '@/components/template-badges';
import ViewLinks from '@/components/view-links';
import AppLayout from '@/layouts/app-layout';
import { matches, plural } from '@/lib/format';
import type { TemplateFigures, TemplateSummary } from '@/types/flow';
import type { SharedProps } from '@/types/shared';

export default function Templates({
    archived,
    templates,
    groups,
    statistics,
}: {
    archived: boolean;
    templates: TemplateSummary[];
    groups: string[];
    statistics: Record<string, TemplateFigures> | null;
}) {
    const { auth } = usePage<SharedProps>().props;
    const [query, setQuery] = useState('');
    const [form, setForm] = useState<FormSpec | null>(null);
    const shown = templates.filter((t) =>
        matches(query, t.title, t.description, t.process_number, t.group),
    );
    const create = () =>
        setForm({
            title: 'Neue Vorlage',
            url: '/vorlagen',
            submit: 'Anlegen',
            fields: [
                {
                    name: 'title',
                    label: 'Name',
                    required: true,
                    placeholder: 'z. B. Klassenlager planen',
                },
                {
                    name: 'group',
                    label: 'Gruppe',
                    required: true,
                    hint: `Vorhanden: ${groups.join(', ')}`,
                },
            ],
        });

    return (
        <AppLayout
            title={archived ? 'Archivierte Vorlagen' : 'Ablaufvorlagen'}
            description="Welche Schritte in welcher Reihenfolge nötig sind, wer sie ausführt und auf welche Quelle sie sich stützen."
            actions={
                auth?.can['templates.edit'] ? (
                    <Button onClick={create}>Neue Vorlage</Button>
                ) : null
            }
        >
            <div className="flex flex-wrap items-center justify-between gap-3">
                <ViewLinks
                    label="Stand"
                    links={[
                        {
                            href: '/vorlagen',
                            label: 'Aktiv',
                            current: !archived,
                        },
                        {
                            href: '/vorlagen?stand=archiviert',
                            label: 'Archiviert',
                            current: archived,
                        },
                    ]}
                />
                <SearchField
                    aria-label="Vorlagen filtern"
                    placeholder="Name, Gruppe oder Nummer"
                    value={query}
                    onValueChange={setQuery}
                />
            </div>
            {shown.length === 0 ? (
                <Nothing
                    title={
                        query
                            ? 'Keine Vorlage passt zur Eingabe'
                            : 'Keine Vorlagen'
                    }
                />
            ) : (
                [...new Set(shown.map((t) => t.group))].map((group) => (
                    <Section key={group} title={group}>
                        <ul className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                            {shown
                                .filter((t) => t.group === group)
                                .map((t) => (
                                    <li key={t.code}>
                                        <TemplateCard
                                            template={t}
                                            figures={statistics?.[t.code]}
                                        />
                                    </li>
                                ))}
                        </ul>
                    </Section>
                ))
            )}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}

function TemplateCard({
    template: t,
    figures,
}: {
    template: TemplateSummary;
    figures?: TemplateFigures;
}) {
    return (
        <Link
            href={`/vorlagen/${t.code}`}
            className="flex h-full flex-col gap-1 rounded-lg border border-border bg-card p-4 text-sm hover:bg-accent focus-visible:outline-2 focus-visible:outline-ring"
        >
            <span className="font-medium">{t.title}</span>
            <span className="text-muted-foreground">{t.description}</span>
            <span className="mt-auto pt-2 text-xs text-muted-foreground">
                Version {t.version}, {plural(t.steps, 'Schritt', 'Schritte')}
                {t.active_runs > 0 ? `, ${t.active_runs} laufend` : ''}
            </span>
            {figures ? (
                <span className="text-xs text-muted-foreground">
                    Letzte 12 Monate: {figures.completed} abgeschlossen,{' '}
                    {plural(figures.median_days, 'Tag', 'Tage')} Dauer,{' '}
                    {figures.on_time_percent} % fristgerecht
                </span>
            ) : null}
            <span className="flex flex-wrap gap-1">
                <TemplateBadge status={t.status} />
                <FindingBadges {...t} />
                {t.triggers.length > 0 ? (
                    <Badge variant="info" title={t.triggers.join('; ')}>
                        startet automatisch
                    </Badge>
                ) : null}
                {['due', 'soon'].includes(t.review.state) ? (
                    <ReviewBadge review={t.review} />
                ) : null}
            </span>
        </Link>
    );
}
