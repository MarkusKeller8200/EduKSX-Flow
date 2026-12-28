import {
    Badge,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Nothing } from '@/components/data-list';
import ViewLinks from '@/components/view-links';
import AppLayout from '@/layouts/app-layout';
import { dateTime } from '@/lib/format';
import { PageLinks } from '@/pages/call-log';

const ACTIONS: Record<string, string> = {
    'login.succeeded': 'Anmeldung',
    'login.failed': 'Anmeldung fehlgeschlagen',
    'login.locked': 'Anmeldung vorübergehend gesperrt',
    'session.logout': 'Abmeldung',
    'session.expired': 'Sitzung abgelaufen',
    'passkey.added': 'Passkey eingerichtet',
    'passkey.removed': 'Passkey entfernt',
    'mfa.step_up': 'Mit Passkey bestätigt',
    'mfa.enabled': 'Zweiter Faktor eingerichtet',
    'mfa.recovery_used': 'Wiederherstellungscode verwendet',
    'settings.updated': 'Einstellungen geändert',
    'persons.disclosed': 'Auskunft zu einer Person erstellt',
    'roles.changed': 'Rolle geändert',
    'erasure.applied': 'Daten gelöscht',
    'account.created': 'Konto angelegt',
    'account.locked': 'Konto gesperrt',
    'account.deleted': 'Konto gelöscht',
    'account.unlocked': 'Konto entsperrt',
    'password.reset': 'Passwort zurückgesetzt',
    'mfa.reset': 'Zweiter Faktor zurückgesetzt',
};

export default function SecurityLog({
    platform,
    page,
    more,
    entries,
}: {
    /** Passkeys und Befehle statt Konten und Einstellungen */
    platform: boolean;
    page: number;
    more: boolean;
    entries: {
        id: string;
        at: string;
        action: string;
        actor: string;
        result: string | null;
        reason: string | null;
    }[];
}) {
    const link = (number: number) =>
        `/admin/sicherheitsprotokoll?${platform ? 'bereich=plattform&' : ''}seite=${number}`;

    return (
        <AppLayout
            title="Sicherheitsprotokoll"
            description="Anmeldungen, Änderungen an Konten und Einstellungen. Einträge lassen sich nicht ändern."
        >
            <ViewLinks
                label="Bereich"
                links={[
                    {
                        href: '/admin/sicherheitsprotokoll',
                        label: 'Konten und Einstellungen',
                        current: !platform,
                    },
                    {
                        href: '/admin/sicherheitsprotokoll?bereich=plattform',
                        label: 'Passkeys und Befehle',
                        current: platform,
                    },
                ]}
            />
            {entries.length > 0 ? (
                <Table scrollLabel="Sicherheitsprotokoll">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Zeit</TableHead>
                            <TableHead>Was</TableHead>
                            <TableHead>Wer</TableHead>
                            <TableHead>Ergebnis</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {entries.map((e) => (
                            <TableRow key={e.id}>
                                <TableCell className="whitespace-nowrap tabular-nums">
                                    {dateTime(e.at)}
                                </TableCell>
                                <TableCell>
                                    {ACTIONS[e.action] ?? e.action}
                                    {e.reason ? (
                                        <span className="block text-sm text-muted-foreground">
                                            {e.reason}
                                        </span>
                                    ) : null}
                                </TableCell>
                                <TableCell>{e.actor}</TableCell>
                                <TableCell>
                                    {e.result === 'denied' ||
                                    e.result === 'failed' ? (
                                        <Badge variant="warning">
                                            {e.result === 'denied'
                                                ? 'abgelehnt'
                                                : 'gescheitert'}
                                        </Badge>
                                    ) : null}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            ) : (
                <Nothing title="Keine Einträge" />
            )}
            <PageLinks
                prev={page > 1 ? link(page - 1) : null}
                next={more ? link(page + 1) : null}
            />
        </AppLayout>
    );
}
