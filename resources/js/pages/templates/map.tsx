import { Link } from '@inertiajs/react';
import { Badge } from '@eduksx/ui';
import { Section } from '@/components/data-list';
import { ReviewBadge, TemplateBadge } from '@/components/template-badges';
import AppLayout from '@/layouts/app-layout';
import type { TemplateSummary } from '@/types/flow';

export default function ProcessMap({
    templates,
    categories,
}: {
    templates: TemplateSummary[];
    categories: Record<string, string>;
}) {
    return (
        <AppLayout
            title="Prozesslandkarte"
            description="Alle Vorlagen als Prozesse der Schule. Kategorie und Nummer stehen im Prozessblatt der Vorlage."
        >
            {Object.entries(categories).map(([key, label]) => {
                const own = templates.filter((t) => t.process_category === key);

                return (
                    <Section key={key} title={`${label}e (${own.length})`}>
                        <div className="grid gap-4 rounded-lg bg-muted/60 p-4 md:grid-cols-2 xl:grid-cols-3">
                            {[...new Set(own.map((t) => t.group))].map(
                                (group) => (
                                    <div key={group}>
                                        <h3 className="mb-2 text-sm font-medium">
                                            {group}
                                        </h3>
                                        <ul className="flex flex-col gap-2">
                                            {own
                                                .filter(
                                                    (t) => t.group === group,
                                                )
                                                .map((t) => (
                                                    <li key={t.code}>
                                                        <Process template={t} />
                                                    </li>
                                                ))}
                                        </ul>
                                    </div>
                                ),
                            )}
                            {own.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Keine Vorlage in dieser Kategorie.
                                </p>
                            ) : null}
                        </div>
                    </Section>
                );
            })}
        </AppLayout>
    );
}

function Process({ template: t }: { template: TemplateSummary }) {
    return (
        <Link
            href={`/vorlagen/${t.code}`}
            className="flex flex-col gap-1 rounded-md border border-border bg-card px-3 py-2 text-sm hover:bg-accent focus-visible:outline-2 focus-visible:outline-ring"
        >
            <span className="font-medium">{t.title}</span>
            <span className="flex flex-wrap items-center gap-1 text-xs text-muted-foreground">
                {t.process_number}
                {t.status === 'released' ? null : (
                    <TemplateBadge status={t.status} />
                )}
                {['due', 'soon'].includes(t.review.state) ? (
                    <ReviewBadge review={t.review} />
                ) : null}
                {t.active_runs > 0 ? (
                    <Badge variant="info">{t.active_runs} laufend</Badge>
                ) : null}
            </span>
        </Link>
    );
}
