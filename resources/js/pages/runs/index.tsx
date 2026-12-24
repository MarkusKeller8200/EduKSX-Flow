import { Link, usePage } from '@inertiajs/react';
import { buttonClasses, SearchField } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing } from '@/components/data-list';
import RunTable from '@/components/run-table';
import ViewLinks from '@/components/view-links';
import AppLayout from '@/layouts/app-layout';
import { matches } from '@/lib/format';
import type { RunSummary } from '@/types/flow';
import type { SharedProps } from '@/types/shared';

export default function Runs({
    ended,
    runs,
}: {
    ended: boolean;
    runs: RunSummary[];
}) {
    const { auth } = usePage<SharedProps>().props;
    const [query, setQuery] = useState('');
    const shown = runs.filter((r) =>
        matches(query, r.subject, r.title, r.number),
    );

    return (
        <AppLayout
            title={ended ? 'Beendete Abläufe' : 'Laufende Abläufe'}
            description="Jeder Ablauf arbeitet mit der Fassung der Vorlage beim Start. Spätere Änderungen an der Vorlage betreffen ihn nicht."
            actions={
                auth?.can['runs.start'] ? (
                    <Link href="/ablaeufe/neu" className={buttonClasses()}>
                        Ablauf starten
                    </Link>
                ) : null
            }
        >
            <div className="flex flex-wrap items-center justify-between gap-3">
                <ViewLinks
                    label="Stand"
                    links={[
                        {
                            href: '/ablaeufe',
                            label: 'Laufend',
                            current: !ended,
                        },
                        {
                            href: '/ablaeufe?stand=beendet',
                            label: 'Beendet',
                            current: ended,
                        },
                    ]}
                />
                <SearchField
                    aria-label="Abläufe filtern"
                    placeholder="Bezeichnung oder Nummer"
                    value={query}
                    onValueChange={setQuery}
                />
            </div>
            {shown.length > 0 ? (
                <RunTable runs={shown} />
            ) : (
                <Nothing
                    title={
                        query
                            ? 'Kein Ablauf passt zur Eingabe'
                            : ended
                              ? 'Noch kein Ablauf beendet'
                              : 'Es läuft kein Ablauf'
                    }
                />
            )}
        </AppLayout>
    );
}
