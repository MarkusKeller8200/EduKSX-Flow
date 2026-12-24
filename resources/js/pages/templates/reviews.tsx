import { usePage } from '@inertiajs/react';
import {
    Button,
    Metric,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import { ReviewBadge } from '@/components/template-badges';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import { reviewForm } from '@/lib/template-forms';
import type { TemplateSummary } from '@/types/flow';
import type { SharedProps } from '@/types/shared';

export default function Reviews({
    templates,
    categories,
}: {
    templates: TemplateSummary[];
    categories: Record<string, string>;
}) {
    const { auth } = usePage<SharedProps>().props;
    const [form, setForm] = useState<FormSpec | null>(null);
    const rank = (t: TemplateSummary) =>
        `${t.review.state === 'due' ? 0 : 1}${t.review.next ?? '9999'}`;
    const sorted = [...templates].sort((a, b) =>
        rank(a).localeCompare(rank(b)),
    );
    const count = (state: string) =>
        templates.filter((t) => t.review.state === state).length;

    return (
        <AppLayout
            title="Reviews"
            description="Jede Vorlage wird regelmässig überprüft. Ändert sich eine Rechtsgrundlage, ist das Review sofort fällig."
        >
            <div className="grid gap-4 sm:grid-cols-3">
                <Metric label="fällig" value={count('due')} />
                <Metric label="fällig in 30 Tagen" value={count('soon')} />
                <Metric label="Vorlagen" value={templates.length} />
            </div>
            <Table scrollLabel="Reviews der Vorlagen">
                <TableHeader>
                    <TableRow>
                        <TableHead>Nummer</TableHead>
                        <TableHead>Vorlage</TableHead>
                        <TableHead>Letztes Review</TableHead>
                        <TableHead>Nächstes Review</TableHead>
                        <TableHead>Stand</TableHead>
                        {auth?.can.steering ? (
                            <TableHead>Aktion</TableHead>
                        ) : null}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {sorted.map((t) => (
                        <TableRow key={t.code}>
                            <TableCell className="whitespace-nowrap">
                                {t.process_number}
                            </TableCell>
                            <TableCell className="min-w-56">
                                <TextLink href={`/vorlagen/${t.code}`}>
                                    {t.title}
                                </TextLink>
                                <span className="block text-sm text-muted-foreground">
                                    {t.review.reason ??
                                        categories[t.process_category]}
                                </span>
                            </TableCell>
                            <TableCell className="tabular-nums">
                                {day(t.review.last)}
                            </TableCell>
                            <TableCell className="tabular-nums">
                                {day(t.review.next)}
                            </TableCell>
                            <TableCell>
                                <ReviewBadge review={t.review} />
                            </TableCell>
                            {auth?.can.steering ? (
                                <TableCell>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        aria-label={`Review zu «${t.title}» erfassen`}
                                        onClick={() =>
                                            setForm(reviewForm(t.code, t.title))
                                        }
                                    >
                                        Erfassen
                                    </Button>
                                </TableCell>
                            ) : null}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
