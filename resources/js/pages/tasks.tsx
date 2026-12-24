import { usePage } from '@inertiajs/react';
import { Alert } from '@eduksx/ui';
import { Nothing, Section } from '@/components/data-list';
import TaskTable from '@/components/task-table';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import type { FlowFunction, Task } from '@/types/flow';
import type { SharedProps } from '@/types/shared';

type Person = { name: string; until: string };

export default function Tasks({
    tasks,
    upcoming,
    substituting,
    absent,
    notices,
    functions,
}: {
    tasks: Task[];
    upcoming: Task[];
    substituting: Person[];
    absent: Person[];
    notices: {
        id: number;
        day: string;
        text: string;
        run_id: string | null;
    }[];
    functions: FlowFunction[];
}) {
    const { auth } = usePage<SharedProps>().props;
    const list = (people: Person[]) =>
        people.map((p) => `${p.name} (bis ${day(p.until)})`).join(', ');

    return (
        <AppLayout
            title="Meine Aufgaben"
            description={
                auth?.function ? `Als ${auth.function.name}` : undefined
            }
        >
            {substituting.length > 0 ? (
                <Alert variant="info">
                    Sie vertreten heute: {list(substituting)}. Deren Aufgaben
                    stehen in der Liste.
                </Alert>
            ) : null}
            {absent.length > 0 ? (
                <Alert variant="warning">
                    Für Ihre Funktion ist eine Abwesenheit erfasst. Ihre
                    Aufgaben sieht auch: {list(absent)}.
                </Alert>
            ) : null}
            <Section title={`Zu erledigen (${tasks.length})`}>
                {tasks.length > 0 ? (
                    <TaskTable
                        tasks={tasks}
                        functions={functions}
                        label="Zu erledigen"
                    />
                ) : (
                    <Nothing title="Nichts zu erledigen">
                        Eine Aufgabe erscheint, sobald die Schritte davor
                        erledigt sind.
                    </Nothing>
                )}
            </Section>
            {upcoming.length > 0 ? (
                <Section title="In den nächsten 21 Tagen">
                    <TaskTable
                        tasks={upcoming}
                        functions={functions}
                        label="Demnächst"
                        actions={false}
                    />
                </Section>
            ) : null}
            <Section title="Zur Information">
                {notices.length > 0 ? (
                    <ul className="flex flex-col gap-2 text-sm">
                        {notices.map((n) => (
                            <li key={n.id} className="flex gap-3">
                                <span className="shrink-0 text-muted-foreground tabular-nums">
                                    {day(n.day)}
                                </span>
                                <span>
                                    {n.text}{' '}
                                    {n.run_id ? (
                                        <TextLink
                                            href={`/ablaeufe/${n.run_id}`}
                                        >
                                            Zum Ablauf
                                        </TextLink>
                                    ) : null}
                                </span>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Keine Mitteilungen.
                    </p>
                )}
            </Section>
        </AppLayout>
    );
}
