import { EmptyState } from '@eduksx/ui';
import type { ReactNode } from 'react';

/** Bezeichnung und Wert untereinander bzw. ab Tablet nebeneinander. */
export function Facts({
    items,
}: {
    items: { label: ReactNode; value: ReactNode }[];
}) {
    return (
        <dl className="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[minmax(8rem,auto)_1fr]">
            {items.map((item, index) => (
                <div key={index} className="contents">
                    <dt className="text-muted-foreground">{item.label}</dt>
                    <dd className="min-w-0 wrap-anywhere">{item.value}</dd>
                </div>
            ))}
        </dl>
    );
}

export function Section({
    title,
    description,
    actions,
    children,
}: {
    title: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="flex min-w-0 flex-col gap-3">
            <div className="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 className="text-lg font-semibold">{title}</h2>
                    {description ? (
                        <p className="max-w-3xl text-sm text-muted-foreground">
                            {description}
                        </p>
                    ) : null}
                </div>
                {actions}
            </div>
            {children}
        </section>
    );
}

export function Nothing({
    title,
    children,
}: {
    title: string;
    children?: ReactNode;
}) {
    return <EmptyState title={title} description={children} />;
}
