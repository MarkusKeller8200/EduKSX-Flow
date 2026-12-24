import { router, usePage } from '@inertiajs/react';
import {
    Badge,
    Button,
    Card,
    CardContent,
    CardFooter,
    CardHeader,
} from '@eduksx/ui';
import { Nothing, Section } from '@/components/data-list';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { plural } from '@/lib/format';
import type { SharedProps } from '@/types/shared';

type Head = { code: string; title: string };
type Plan = {
    added: Head[];
    removed: Head[];
    changed: (Head & { label: string; from: string; to: string })[];
    conflicts: (Head & { text: string })[];
};
type Entry = {
    code: string;
    title: string;
    group: string;
    description: string | null;
    version: number;
    note: string | null;
    steps: number;
    local_version: number | null;
    base_version: number | null;
    plan: Plan | null;
};

export default function LibraryPage({
    entries,
    adapted,
}: {
    entries: Entry[];
    adapted: { code: string; title: string; base_version: number }[];
}) {
    const { auth } = usePage<SharedProps>().props;
    const updates = entries.filter((e) => e.plan);
    const fresh = entries.filter((e) => !e.plan);
    const adopt = auth?.can['templates.edit']
        ? (code: string) => router.post(`/bibliothek/${code}`)
        : undefined;

    return (
        <AppLayout
            title="Bibliothek"
            description="Musterprozesse des EduKSX-Standards. Übernommenes lässt sich anpassen; neue Fassungen des Standards überschreiben eigene Anpassungen nie."
        >
            {entries.length === 0 ? (
                <Nothing title="Alles auf dem neusten Stand" />
            ) : null}
            {updates.length > 0 ? (
                <Section title="Neue Fassungen übernommener Vorlagen">
                    <Cards entries={updates} adopt={adopt} />
                </Section>
            ) : null}
            {fresh.length > 0 ? (
                <Section title="Noch nicht übernommen">
                    <Cards entries={fresh} adopt={adopt} />
                </Section>
            ) : null}
            <Section title="Lokal angepasste Vorlagen">
                {adapted.length > 0 ? (
                    <ul className="flex flex-col gap-1 text-sm">
                        {adapted.map((t) => (
                            <li key={t.code}>
                                <TextLink href={`/vorlagen/${t.code}`}>
                                    {t.title}
                                </TextLink>
                                , Basis Standardversion {t.base_version}
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="text-sm text-muted-foreground">Keine.</p>
                )}
            </Section>
        </AppLayout>
    );
}

function Cards({
    entries,
    adopt,
}: {
    entries: Entry[];
    adopt?: (code: string) => void;
}) {
    return (
        <ul className="grid gap-4 lg:grid-cols-2">
            {entries.map((e) => (
                <li key={e.code}>
                    <Card className="h-full">
                        <CardHeader
                            level={3}
                            title={e.title}
                            description={
                                e.plan
                                    ? `Standardversion ${e.version}, bei Ihnen Basis ${e.base_version}`
                                    : `${e.group}, ${plural(e.steps, 'Schritt', 'Schritte')}`
                            }
                        />
                        <CardContent className="flex flex-col gap-3 text-sm">
                            <p>{e.note ?? e.description}</p>
                            {e.plan ? <PlanList plan={e.plan} /> : null}
                        </CardContent>
                        {adopt ? (
                            <CardFooter>
                                <Button
                                    variant={e.plan ? 'default' : 'outline'}
                                    onClick={() => adopt(e.code)}
                                >
                                    {e.plan
                                        ? 'Änderungen als Entwurf übernehmen'
                                        : 'Als Entwurf übernehmen'}
                                </Button>
                            </CardFooter>
                        ) : null}
                    </Card>
                </li>
            ))}
        </ul>
    );
}

function PlanList({ plan }: { plan: Plan }) {
    return (
        <ul className="flex flex-col gap-2">
            {plan.added.map((s) => (
                <li key={s.code}>
                    <Badge variant="success">neu</Badge> {s.title}
                </li>
            ))}
            {plan.removed.map((s) => (
                <li key={s.code}>
                    <Badge variant="destructive">entfällt</Badge> {s.title}
                </li>
            ))}
            {plan.changed.map((s) => (
                <li key={s.code + s.label}>
                    <Badge variant="warning">{s.label}</Badge> {s.title}:{' '}
                    {s.from || 'leer'} → {s.to || 'leer'}
                </li>
            ))}
            {plan.conflicts.map((s) => (
                <li key={s.code + s.text}>
                    <Badge variant="info">eigene Anpassung bleibt</Badge>{' '}
                    {s.title}: {s.text}
                </li>
            ))}
        </ul>
    );
}
