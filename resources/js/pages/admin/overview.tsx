import { Alert, Metric } from '@eduksx/ui';
import AppLayout from '@/layouts/app-layout';

export default function AdminOverview({
    counts,
    gateway,
    simulation,
}: {
    counts: Record<
        'users' | 'locked' | 'templates' | 'running' | 'ended' | 'undelivered',
        number
    >;
    gateway: string;
    simulation: boolean;
}) {
    return (
        <AppLayout
            title="Cockpit"
            description="Zahlen zum Betrieb. Inhalte von Abläufen sieht die Administration hier nicht."
        >
            {simulation ? (
                <Alert variant="warning" title="Simulation ist eingeschaltet">
                    Der Testtag lässt sich vorspulen und Ereignisse lassen sich
                    von Hand auslösen. In der Produktion ist beides
                    ausgeschaltet.
                </Alert>
            ) : null}
            {gateway === 'simulated' ? (
                <Alert variant="info" title="Keine Verbindung zu Modulen">
                    Aufrufe an andere Module laufen als Simulation, bis die
                    Verbindung mit FLOW_GATEWAY eingerichtet ist.
                </Alert>
            ) : null}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Metric label="aktive Konten" value={counts.users} />
                <Metric label="gesperrte Konten" value={counts.locked} />
                <Metric
                    label="freigegebene Vorlagen"
                    value={counts.templates}
                />
                <Metric label="laufende Abläufe" value={counts.running} />
                <Metric label="beendete Abläufe" value={counts.ended} />
                <Metric
                    label="nicht zugestellte Ereignisse"
                    value={counts.undelivered}
                />
            </div>
        </AppLayout>
    );
}
