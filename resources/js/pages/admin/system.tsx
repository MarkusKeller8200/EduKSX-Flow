import {
    Alert,
    Badge,
    CheckResults,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Facts, Nothing, Section } from '@/components/data-list';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { dateTime, fileSize } from '@/lib/format';

type System = {
    version: string;
    core_version: string | null;
    php: string;
    stage: string;
    checks: { area: string; name: string; status: string; hint: string }[];
    environment: {
        name: string;
        group: string;
        secret: boolean;
        meaning: string;
        set: boolean;
        from_file: boolean;
        value: string | null;
    }[];
    update: {
        enabled: boolean;
        latest: string | null;
        newer: boolean;
        url: string | null;
    };
};
type Backup = {
    id: string | null;
    created_at: string;
    size: number;
    origin: string;
    state: string;
    expires_at: string | null;
};

const LEVELS: Record<string, 'error' | 'warning' | 'info'> = {
    error: 'error',
    fail: 'error',
    warning: 'warning',
    warn: 'warning',
};
const STAGES: Record<string, string> = {
    prod: 'Produktion',
    test: 'Test',
    dev: 'Entwicklung',
};

export default function SystemPage({
    system,
    backups,
}: {
    system: System;
    backups: Backup[];
}) {
    const findings = system.checks.filter((c) => LEVELS[c.status]);

    return (
        <AppLayout
            title="System und Sicherungen"
            description="Zustand der Installation. Geheime Werte erscheinen nie."
        >
            {system.update.newer ? (
                <Alert
                    variant="info"
                    title={`Version ${system.update.latest} ist verfügbar`}
                >
                    {system.update.url ? (
                        <TextLink href={system.update.url} external>
                            Änderungen lesen
                        </TextLink>
                    ) : null}
                </Alert>
            ) : null}
            <Section title="Version">
                <Facts
                    items={[
                        { label: 'EduKSX-Flow', value: system.version },
                        {
                            label: 'EduKSX-Core',
                            value: system.core_version ?? 'unbekannt',
                        },
                        { label: 'PHP', value: system.php },
                        {
                            label: 'Umgebung',
                            value: STAGES[system.stage] ?? system.stage,
                        },
                    ]}
                />
            </Section>
            <CheckResults
                title={`Prüfungen (${system.checks.length})`}
                results={findings.map((c) => ({
                    id: c.area + c.name,
                    level: LEVELS[c.status],
                    message: `${c.name}: ${c.hint}`,
                    where: c.area,
                }))}
            />
            <Section
                title="Sicherungen"
                description="Erstellt werden sie vom Script bzw. vom Betrieb. Herunterladen ist hier nicht möglich."
            >
                {backups.length > 0 ? (
                    <Table scrollLabel="Sicherungen">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Erstellt</TableHead>
                                <TableHead>Herkunft</TableHead>
                                <TableHead numeric>Grösse</TableHead>
                                <TableHead>Aufbewahrt bis</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {backups.map((b) => (
                                <TableRow key={b.id ?? b.created_at}>
                                    <TableCell>
                                        {dateTime(b.created_at)}
                                    </TableCell>
                                    <TableCell>
                                        {b.origin === 'operation'
                                            ? 'Betrieb'
                                            : 'Anwendung'}{' '}
                                        {b.size === 0 ? (
                                            <Badge variant="destructive">
                                                leer
                                            </Badge>
                                        ) : null}
                                    </TableCell>
                                    <TableCell numeric>
                                        {fileSize(b.size)}
                                    </TableCell>
                                    <TableCell>
                                        {b.expires_at
                                            ? dateTime(b.expires_at)
                                            : 'nicht festgelegt'}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                ) : (
                    <Nothing title="Keine Sicherung gefunden" />
                )}
            </Section>
            <Section title="Werte der Umgebung">
                <Table scrollLabel="Werte der Umgebung">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Bedeutung</TableHead>
                            <TableHead>Wert</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {system.environment.map((e) => (
                            <TableRow key={e.name}>
                                <TableCell>
                                    <code className="text-xs">{e.name}</code>
                                </TableCell>
                                <TableCell className="text-sm">
                                    {e.meaning}
                                </TableCell>
                                <TableCell className="text-sm wrap-anywhere">
                                    {e.value ??
                                        (e.set
                                            ? e.from_file
                                                ? 'gesetzt (Datei)'
                                                : 'gesetzt'
                                            : 'nicht gesetzt')}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Section>
        </AppLayout>
    );
}
