import { Link } from '@inertiajs/react';
import { buttonClasses } from '@eduksx/ui';
import CallTable, { CALL_STATUS } from '@/components/call-table';
import type { Call } from '@/components/call-table';
import { Nothing } from '@/components/data-list';
import ViewLinks from '@/components/view-links';
import AppLayout from '@/layouts/app-layout';

export default function CallLog({
    status,
    calls,
}: {
    status: string | null;
    calls: {
        data: Call[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}) {
    return (
        <AppLayout
            title="Aufrufprotokoll"
            description="Jeder Aufruf an ein anderes Modul mit Angaben und Antwort. Einträge lassen sich nicht ändern."
        >
            <ViewLinks
                label="Ergebnis"
                links={[
                    {
                        href: '/protokoll',
                        label: 'Alle',
                        current: status === null,
                    },
                    ...Object.entries(CALL_STATUS).map(([key, [label]]) => ({
                        href: `/protokoll?status=${key}`,
                        label,
                        current: status === key,
                    })),
                ]}
            />
            {calls.data.length > 0 ? (
                <CallTable calls={calls.data} />
            ) : (
                <Nothing title="Keine Aufrufe" />
            )}
            <PageLinks prev={calls.prev_page_url} next={calls.next_page_url} />
        </AppLayout>
    );
}

export function PageLinks({
    prev,
    next,
}: {
    prev: string | null;
    next: string | null;
}) {
    return prev || next ? (
        <nav aria-label="Seiten" className="flex gap-2">
            {prev ? (
                <Link
                    href={prev}
                    className={buttonClasses({ variant: 'outline' })}
                >
                    Neuere
                </Link>
            ) : null}
            {next ? (
                <Link
                    href={next}
                    className={buttonClasses({ variant: 'outline' })}
                >
                    Ältere
                </Link>
            ) : null}
        </nav>
    ) : null;
}
