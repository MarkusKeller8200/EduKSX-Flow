import { router } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    DeleteButton,
    Dialog,
    Field,
    Input,
} from '@eduksx/ui';
import { useEffect, useState } from 'react';
import { Facts, Nothing } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import { createPasskey, passkeysSupported } from '@/lib/passkey';

type Passkey = {
    id: string;
    label: string;
    synced: boolean;
    created_on: string;
    last_used_on: string | null;
};

const LABEL_HINT =
    'Name des Geräts, z. B. «Laptop Büro». Höchstens 40 Zeichen, keine Angaben zu Personen.';

export default function Account({
    email,
    passkeys,
    recovery_codes,
}: {
    email: string;
    passkeys: Passkey[];
    recovery_codes: number;
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const [adding, setAdding] = useState(false);
    const [supported, setSupported] = useState(true);
    useEffect(() => setSupported(passkeysSupported()), []);

    return (
        <AppLayout
            title="Mein Konto"
            description="Womit Sie sich bei Flow anmelden."
            actions={
                <Button disabled={!supported} onClick={() => setAdding(true)}>
                    Passkey einrichten
                </Button>
            }
        >
            {supported ? null : (
                <Alert variant="warning">
                    Dieser Browser kann keine Passkeys. Bitte einen aktuellen
                    Browser verwenden.
                </Alert>
            )}
            {passkeys.length === 1 ? (
                <Alert>
                    Richten Sie einen zweiten Passkey auf einem anderen Gerät
                    ein. So kommen Sie auch hinein, wenn ein Gerät fehlt.
                </Alert>
            ) : null}
            <Card>
                <CardHeader
                    title="Passkeys"
                    description="Anmelden mit Fingerabdruck, Gesicht oder PIN des Geräts, ohne Passwort und Code."
                />
                <CardContent className="flex flex-col gap-4">
                    {passkeys.length === 0 ? (
                        <Nothing title="Noch kein Passkey eingerichtet" />
                    ) : (
                        <ul className="flex flex-col divide-y divide-border">
                            {passkeys.map((p) => (
                                <li
                                    key={p.id}
                                    className="flex flex-wrap items-center justify-between gap-3 py-3"
                                >
                                    <span className="min-w-0">
                                        <span className="flex flex-wrap items-center gap-2 font-medium">
                                            {p.label}
                                            {p.synced ? (
                                                <Badge variant="outline">
                                                    synchronisiert
                                                </Badge>
                                            ) : null}
                                        </span>
                                        <span className="block text-sm text-muted-foreground">
                                            eingerichtet {day(p.created_on)},{' '}
                                            {p.last_used_on
                                                ? `zuletzt verwendet ${day(p.last_used_on)}`
                                                : 'noch nie verwendet'}
                                        </span>
                                    </span>
                                    <span className="flex gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`${p.label} umbenennen`}
                                            onClick={() =>
                                                setForm({
                                                    title: 'Passkey umbenennen',
                                                    url: `/konto/passkeys/${p.id}`,
                                                    method: 'put',
                                                    submit: 'Speichern',
                                                    fields: [
                                                        {
                                                            name: 'label',
                                                            label: 'Bezeichnung',
                                                            required: true,
                                                            hint: LABEL_HINT,
                                                        },
                                                    ],
                                                    initial: { label: p.label },
                                                })
                                            }
                                        >
                                            Umbenennen
                                        </Button>
                                        <DeleteButton
                                            size="sm"
                                            iconOnly
                                            itemKind="Passkey"
                                            itemName={p.label}
                                            consequence="Die Anmeldung mit diesem Passkey geht danach nicht mehr."
                                            onDelete={() =>
                                                router.delete(
                                                    `/konto/passkeys/${p.id}`,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        />
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                    <p className="max-w-3xl text-sm text-muted-foreground">
                        Fingerabdruck und Gesicht bleiben auf Ihrem Gerät, Flow
                        erhält sie nie. Synchronisierte Passkeys liegen beim
                        Anbieter des Geräts, z. B. Apple, Google oder Microsoft.
                        Auf Geräten, die mehrere Personen nutzen, keinen Passkey
                        speichern: dort mit dem Telefon (QR-Code) oder einem
                        Sicherheitsschlüssel anmelden.
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader title="Weitere Wege" />
                <CardContent>
                    <Facts
                        items={[
                            { label: 'Anmeldename', value: email },
                            {
                                label: 'Authenticator-App',
                                value: 'eingerichtet, zusammen mit dem Passwort',
                            },
                            {
                                label: 'Wiederherstellungscodes',
                                value: `${recovery_codes} übrig`,
                            },
                        ]}
                    />
                </CardContent>
            </Card>
            <FormDialog form={form} onClose={() => setForm(null)} />
            {adding ? <AddDialog onClose={() => setAdding(false)} /> : null}
        </AppLayout>
    );
}

function AddDialog({ onClose }: { onClose: () => void }) {
    const [label, setLabel] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    return (
        <Dialog
            open
            onOpenChange={(open) => (open ? undefined : onClose())}
            title="Passkey einrichten"
            description="Danach fragt Ihr Gerät nach Fingerabdruck, Gesicht oder PIN."
            footer={
                <>
                    <Button variant="outline" onClick={onClose}>
                        Abbrechen
                    </Button>
                    <Button type="submit" form="passkey" loading={busy}>
                        Weiter
                    </Button>
                </>
            }
        >
            <form
                id="passkey"
                noValidate
                className="flex flex-col gap-4"
                onSubmit={async (e) => {
                    e.preventDefault();
                    if (label.trim() === '') {
                        setError('Bitte eine Bezeichnung eingeben.');

                        return;
                    }
                    setBusy(true);
                    setError(null);
                    const message = await createPasskey(label.trim());
                    setError(message);
                    if (message !== null) setBusy(false);
                }}
            >
                <Field
                    label="Bezeichnung"
                    required
                    hint={LABEL_HINT}
                    error={error ?? undefined}
                >
                    <Input
                        autoFocus
                        maxLength={40}
                        value={label}
                        onChange={(e) => setLabel(e.target.value)}
                    />
                </Field>
            </form>
        </Dialog>
    );
}
