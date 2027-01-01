import { useForm } from '@inertiajs/react';
import {
    Badge,
    Button,
    Field,
    Input,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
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
    'access.audit.viewed': 'Sicherheitsprotokoll angesehen',
};

const PURPOSES: Record<string, string> = {
    incident: 'Vorfall oder Missbrauch klären',
    subject_access: 'Auskunft an eine betroffene Person',
    supervision: 'Nachweis gegenüber der Aufsicht',
};

type Purpose = { purpose: string; case: string };

export default function SecurityLog({
    platform,
    purpose,
    page,
    more,
    entries,
}: {
    /** Passkeys und Befehle statt Konten und Einstellungen */
    platform: boolean;
    /** Ohne Zweck und Geschäftsnummer zeigt die Seite keine Einträge */
    purpose: Purpose | null;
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
            <PurposeForm
                key={purpose ? `${purpose.purpose} ${purpose.case}` : ''}
                platform={platform}
                purpose={purpose}
            />
            {purpose === null ? null : entries.length > 0 ? (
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

/** Zweck und Geschäftsnummer: stehen nur in der Sitzung und in jedem Eintrag zur Abfrage. */
function PurposeForm({
    platform,
    purpose,
}: {
    platform: boolean;
    purpose: Purpose | null;
}) {
    const [isOpen, setIsOpen] = useState(purpose === null);
    const form = useForm({
        purpose: purpose?.purpose ?? '',
        case: purpose?.case ?? '',
    });

    if (purpose !== null && !isOpen) {
        return (
            <p className="flex flex-wrap items-center gap-2 text-sm">
                <span>
                    Zweck: {PURPOSES[purpose.purpose]}, Geschäftsnummer{' '}
                    {purpose.case}
                </span>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => setIsOpen(true)}
                >
                    Zweck ändern
                </Button>
            </p>
        );
    }

    return (
        <form
            noValidate
            className="flex max-w-xl flex-col gap-4"
            onSubmit={(e) => {
                e.preventDefault();
                form.transform((data) => ({
                    ...data,
                    area: platform ? 'platform' : 'organization',
                }));
                form.post('/admin/sicherheitsprotokoll', {
                    onSuccess: () => setIsOpen(false),
                });
            }}
        >
            <p className="text-sm">
                Bitte zuerst angeben, wofür Sie das Protokoll brauchen. Die
                Angabe gilt 60 Minuten. Jede Ansicht wird damit protokolliert.
            </p>
            <Field label="Zweck" required error={form.errors.purpose}>
                <NativeSelect
                    value={form.data.purpose}
                    onChange={(e) => form.setData('purpose', e.target.value)}
                >
                    <option value="">Bitte wählen</option>
                    {Object.entries(PURPOSES).map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </NativeSelect>
            </Field>
            <Field
                label="Geschäftsnummer"
                required
                hint="Nummer des Vorgangs, zum Beispiel ISV-2027-0042, nie ein Name"
                error={form.errors.case}
            >
                <Input
                    value={form.data.case}
                    autoComplete="off"
                    onChange={(e) => form.setData('case', e.target.value)}
                />
            </Field>
            <div>
                <Button type="submit" loading={form.processing}>
                    Protokoll anzeigen
                </Button>
            </div>
        </form>
    );
}
