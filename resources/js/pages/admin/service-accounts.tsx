import { router } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    CopyField,
    DeleteButton,
    Field,
} from '@eduksx/ui';
import { useState } from 'react';
import { Facts, Nothing } from '@/components/data-list';
import FormDialog from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import { entries } from '@/lib/template-forms';

type Account = {
    id: string;
    name: string;
    purpose: string;
    active: boolean;
    scopes: string[];
    responsible: string | null;
    tokens: {
        id: string;
        prefix: string;
        expires_on: string;
        last_used_at: string | null;
        usable: boolean;
    }[];
};

export default function ServiceAccounts({
    accounts,
    scopes,
    token,
}: {
    accounts: Account[];
    scopes: Record<string, string>;
    token: { name: string; plain: string } | null;
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const url = (account: Account, rest: string) =>
        `/admin/modulzugaenge/${account.id}/${rest}`;
    const scroll = { preserveScroll: true };

    return (
        <AppLayout
            title="Modulzugänge"
            description="Zugänge anderer Module zur API. Jedes Modul erhält einen eigenen Zugang mit den nötigen Rechten."
            actions={
                <Button
                    onClick={() =>
                        setForm({
                            title: 'Zugang anlegen',
                            url: '/admin/modulzugaenge',
                            submit: 'Anlegen',
                            fields: [
                                {
                                    name: 'name',
                                    label: 'Modul',
                                    required: true,
                                    placeholder: 'z. B. EduKSX-Staffing',
                                },
                                {
                                    name: 'purpose',
                                    label: 'Zweck',
                                    required: true,
                                },
                                {
                                    name: 'scopes',
                                    label: 'Rechte',
                                    type: 'multi',
                                    required: true,
                                    options: entries(scopes),
                                },
                            ],
                        })
                    }
                >
                    Zugang anlegen
                </Button>
            }
        >
            {token ? (
                <Alert
                    variant="warning"
                    title={`Token für ${token.name}`}
                    announce
                >
                    <p className="mb-2">
                        Es erscheint nur jetzt. Direkt im anderen Modul
                        eintragen, nicht verschicken.
                    </p>
                    <Field label="Token">
                        <CopyField label="Token kopieren" value={token.plain} />
                    </Field>
                </Alert>
            ) : null}
            {accounts.length === 0 ? (
                <Nothing title="Noch kein Modul hat Zugang" />
            ) : null}
            {accounts.map((a) => (
                <Card key={a.id}>
                    <CardHeader
                        title={
                            <span className="flex items-center gap-2">
                                {a.name}
                                {a.active ? null : (
                                    <Badge variant="destructive">
                                        gesperrt
                                    </Badge>
                                )}
                            </span>
                        }
                        description={a.purpose}
                        action={
                            <span className="flex gap-2">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!a.active}
                                    onClick={() =>
                                        router.post(url(a, 'token'), {}, scroll)
                                    }
                                >
                                    Neues Token
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        router.post(
                                            url(a, 'status'),
                                            {},
                                            scroll,
                                        )
                                    }
                                >
                                    {a.active ? 'Sperren' : 'Aktivieren'}
                                </Button>
                            </span>
                        }
                    />
                    <CardContent className="flex flex-col gap-4">
                        <Facts
                            items={[
                                {
                                    label: 'Rechte',
                                    value: a.scopes
                                        .map((s) => scopes[s] ?? s)
                                        .join(', '),
                                },
                                {
                                    label: 'Verantwortlich',
                                    value: a.responsible ?? 'niemand',
                                },
                            ]}
                        />
                        <ul className="flex flex-col gap-2 text-sm">
                            {a.tokens.map((t) => (
                                <li
                                    key={t.id}
                                    className="flex flex-wrap items-center gap-3"
                                >
                                    <code>{t.prefix}…</code>
                                    <span>gültig bis {day(t.expires_on)}</span>
                                    <span className="text-muted-foreground">
                                        {t.last_used_at
                                            ? `zuletzt verwendet ${day(t.last_used_at)}`
                                            : 'nie verwendet'}
                                    </span>
                                    {t.usable ? (
                                        <DeleteButton
                                            size="sm"
                                            iconOnly
                                            itemKind="Token"
                                            itemName={`${t.prefix}…`}
                                            consequence="Das Modul kann damit nicht mehr zugreifen."
                                            onDelete={() =>
                                                router.delete(
                                                    url(a, `token/${t.id}`),
                                                    scroll,
                                                )
                                            }
                                        />
                                    ) : (
                                        <Badge variant="outline">
                                            ungültig
                                        </Badge>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>
            ))}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
