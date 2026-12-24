import { Badge } from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import { day } from '@/lib/format';
import type { TemplateSummary } from '@/types/flow';

const STATUS: Record<TemplateSummary['status'], [string, BadgeVariant]> = {
    draft: ['Entwurf', 'warning'],
    released: ['freigegeben', 'success'],
    archived: ['archiviert', 'outline'],
};

const REVIEW: Record<string, [string, BadgeVariant]> = {
    due: ['Review fällig', 'destructive'],
    soon: ['Review bald fällig', 'warning'],
    current: ['Review aktuell', 'secondary'],
    none: ['kein Reviewintervall', 'outline'],
};

export function TemplateBadge({
    status,
}: {
    status: TemplateSummary['status'];
}) {
    const [label, variant] = STATUS[status];

    return <Badge variant={variant}>{label}</Badge>;
}

export function ReviewBadge({
    review,
}: {
    review: { state: string; next: string | null; reason: string | null };
}) {
    const [label, variant] = REVIEW[review.state] ?? REVIEW.none;

    return (
        <Badge
            variant={variant}
            title={
                review.reason ??
                (review.next
                    ? `Nächstes Review ${day(review.next)}`
                    : undefined)
            }
        >
            {label}
        </Badge>
    );
}

export function FindingBadges({
    errors,
    warnings,
}: {
    errors: number;
    warnings: number;
}) {
    return (
        <>
            {errors > 0 ? (
                <Badge variant="destructive">{errors} Fehler</Badge>
            ) : null}
            {warnings > 0 ? (
                <Badge variant="outline">
                    {warnings} {warnings === 1 ? 'Hinweis' : 'Hinweise'}
                </Badge>
            ) : null}
        </>
    );
}
