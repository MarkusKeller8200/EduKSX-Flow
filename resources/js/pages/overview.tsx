import { Link, usePage } from '@inertiajs/react';
import {
    Badge,
    buttonClasses,
    Card,
    CardContent,
    CardHeader,
    Metric,
} from '@eduksx/ui';
import type { ReactNode } from 'react';
import { DeadlineBadge, StepBadge } from '@/components/badges';
import { Nothing, Section } from '@/components/data-list';
import RunTable from '@/components/run-table';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { day, plural } from '@/lib/format';
import type { RunSummary, Task } from '@/types/flow';
import type { SharedProps } from '@/types/shared';

type Props = {
    counts: Record<
        | 'mine'
        | 'mine_overdue'
        | 'decisions'
        | 'substituting'
        | 'active'
        | 'paused'
        | 'tasks'
        | 'overdue'
        | 'failed'
        | 'at_risk'
        | 'started_today',
        number
    >;
    mine: Task[];
    decisions: Task[];
    escalations: Task[];
    statutory: Task[];
    failed: Task[];
    automatic: Task[];
    load: { code: string; name: string; count: number }[];
    reviews: {
        code: string;
        title: string;
        state: string;
        next: string | null;
        reason: string | null;
    }[];
    reviews_total: number;
    runs: RunSummary[];
    planner: {
        title: string;
        occurs_on: string;
        templates: { code: string; title: string }[];
    }[];
};

export default function Overview(props: Props) {
    const { counts, load } = props;
    const { auth } = usePage<SharedProps>().props;
    const most = Math.max(1, ...load.map((l) => l.count));

    return (
        <AppLayout
            title="Übersicht"
            description={
                auth?.function ? `Als ${auth.function.name}` : undefined
            }
            actions={
                auth?.can['runs.start'] ? (
                    <Link href="/ablaeufe/neu" className={buttonClasses()}>
                        Ablauf starten
                    </Link>
                ) : null
            }
        >
            {auth?.passkeys === 0 ? (
                <p className="text-sm">
                    Melden Sie sich künftig ohne Passwort und Code an:{' '}
                    <TextLink href="/konto">Passkey einrichten</TextLink>
                </p>
            ) : null}
            <div className="grid grid-cols-2 gap-3 md:grid-cols-4">
                <Metric label="Meine offenen Aufgaben" value={counts.mine} />
                <Metric label="Davon überfällig" value={counts.mine_overdue} />
                <Metric label="Entscheide bei mir" value={counts.decisions} />
                <Metric label="In Vertretung" value={counts.substituting} />
                <Metric
                    label={`Laufende Abläufe${counts.paused ? `, ${counts.paused} pausiert` : ''}`}
                    value={counts.active}
                />
                <Metric label="Offene Aufgaben gesamt" value={counts.tasks} />
                <Metric
                    label="Überfällig oder gefährdet"
                    value={counts.overdue + counts.at_risk}
                />
                <Metric label="Fehlgeschlagen" value={counts.failed} />
            </div>

            <div className="grid items-start gap-4 lg:grid-cols-2">
                <TaskCard
                    title="Zu erledigen"
                    tasks={props.mine}
                    empty="Nichts zu erledigen."
                    more={<TextLink href="/aufgaben">Alle Aufgaben</TextLink>}
                />
                <TaskCard
                    title="Entscheide bei mir"
                    tasks={props.decisions}
                    empty="Kein Entscheid offen."
                />
                <TaskCard
                    title="Fehlgeschlagene Aufrufe"
                    tasks={props.failed}
                    hideEmpty
                />
                <TaskCard
                    title="Eskaliert an die Leitung"
                    tasks={props.escalations}
                    hideEmpty
                />
                <TaskCard
                    title="Gesetzliche Fristen in 30 Tagen"
                    tasks={props.statutory}
                    hideEmpty
                />
                <TaskCard
                    title="Läuft in 7 Tagen automatisch"
                    tasks={props.automatic}
                    hideEmpty
                />
                {load.length > 0 ? (
                    <Card>
                        <CardHeader
                            title="Offene Schritte je Funktion"
                            description="Fällig in den nächsten 30 Tagen"
                        />
                        <CardContent className="flex flex-col gap-3">
                            {load.map((l) => (
                                <div key={l.code} className="text-sm">
                                    <span className="flex justify-between gap-4">
                                        <span>{l.name}</span>
                                        <span className="tabular-nums">
                                            {l.count}
                                        </span>
                                    </span>
                                    <span
                                        aria-hidden
                                        className="mt-1 block h-2 rounded-full bg-primary"
                                        style={{
                                            width: `${(l.count / most) * 100}%`,
                                        }}
                                    />
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                ) : null}
                {props.reviews.length > 0 ? (
                    <Card>
                        <CardHeader
                            title={`Reviews fällig oder bald fällig (${props.reviews_total})`}
                            action={<TextLink href="/reviews">Alle</TextLink>}
                        />
                        <CardContent>
                            <ul className="flex flex-col gap-2 text-sm">
                                {props.reviews.map((r) => (
                                    <li key={r.code}>
                                        <TextLink href={`/vorlagen/${r.code}`}>
                                            {r.title}
                                        </TextLink>{' '}
                                        <span className="text-muted-foreground">
                                            {r.reason ?? day(r.next)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                ) : null}
                {props.planner.length > 0 ? (
                    <Card>
                        <CardHeader title="Termine aus EduKSX-Planner" />
                        <CardContent>
                            <ul className="flex flex-col gap-2 text-sm">
                                {props.planner.map((d) => (
                                    <li key={d.title + d.occurs_on}>
                                        <span className="tabular-nums">
                                            {day(d.occurs_on)}
                                        </span>{' '}
                                        {d.title}
                                        {d.templates.map((t) => (
                                            <Badge
                                                key={t.code}
                                                variant="outline"
                                                className="ml-2"
                                            >
                                                {t.title}
                                            </Badge>
                                        ))}
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                ) : null}
            </div>

            <Section
                title="Laufende Abläufe"
                description={
                    counts.started_today
                        ? `${plural(counts.started_today, 'Ablauf', 'Abläufe')} heute automatisch gestartet`
                        : undefined
                }
                actions={<TextLink href="/ablaeufe">Alle Abläufe</TextLink>}
            >
                {props.runs.length > 0 ? (
                    <RunTable runs={props.runs} />
                ) : (
                    <Nothing title="Es läuft kein Ablauf, an dem Ihre Funktion beteiligt ist." />
                )}
            </Section>
        </AppLayout>
    );
}

function TaskCard({
    title,
    tasks,
    empty,
    more,
    hideEmpty = false,
}: {
    title: string;
    tasks: Task[];
    empty?: string;
    more?: ReactNode;
    hideEmpty?: boolean;
}) {
    if (hideEmpty && tasks.length === 0) return null;

    return (
        <Card>
            <CardHeader title={title} action={more} />
            <CardContent>
                {tasks.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{empty}</p>
                ) : (
                    <ul className="flex flex-col divide-y divide-border text-sm">
                        {tasks.map((t) => (
                            <li
                                key={t.id}
                                className="flex flex-wrap items-center gap-x-3 gap-y-1 py-2 first:pt-0 last:pb-0"
                            >
                                <div className="min-w-48 flex-1">
                                    <TextLink href={`/ablaeufe/${t.run.id}`}>
                                        {t.title}
                                    </TextLink>
                                    <span className="block text-muted-foreground">
                                        {t.run.subject} · {t.role_name}
                                    </span>
                                </div>
                                <span className="tabular-nums">
                                    {day(t.due_on)}
                                </span>
                                {t.deadline ? (
                                    <DeadlineBadge deadline={t.deadline} />
                                ) : (
                                    <StepBadge status={t.status} />
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
