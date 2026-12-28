import { router } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    CopyField,
    DeleteButton,
    Field,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
import FormDialog, { functionOptions } from '@/components/form-dialog';
import type { FormField, FormSpec } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import { entries } from '@/lib/template-forms';
import type { FlowFunction } from '@/types/flow';

type User = {
    id: string;
    name: string;
    email: string;
    role: string;
    functions: string[];
    sites: string[];
    active: boolean;
    two_factor: boolean;
    last_login_on: string | null;
    lock_version: number;
    own: boolean;
};

export default function Users({
    users,
    roles,
    functions,
    sites,
    password,
}: {
    users: User[];
    roles: Record<string, string>;
    functions: FlowFunction[];
    sites: { code: string; name: string; active: boolean }[];
    password: { email: string; password: string } | null;
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const fields: FormField[] = [
        { name: 'name', label: 'Name', required: true },
        {
            name: 'role',
            label: 'Rolle',
            type: 'select',
            required: true,
            options: entries(roles),
            hint: 'Bestimmt, was das Konto grundsätzlich darf.',
        },
        {
            name: 'functions',
            label: 'Funktionen',
            type: 'multi',
            options: functionOptions(functions),
            hint: 'Bestimmen, welche Aufgaben und Abläufe das Konto sieht.',
        },
        ...(sites.length > 0
            ? ([
                  {
                      name: 'sites',
                      label: 'Schulhäuser',
                      type: 'multi',
                      options: sites.map((s) => ({
                          value: s.code,
                          label: s.active ? s.name : `${s.name} (inaktiv)`,
                      })),
                      hint: 'Ohne Auswahl gilt das Konto für alle Schulhäuser.',
                  },
              ] satisfies FormField[])
            : []),
    ];
    const create = () =>
        setForm({
            title: 'Konto anlegen',
            description:
                'Das Passwort erscheint danach einmal. Beim ersten Anmelden richtet die Person den zweiten Faktor ein.',
            url: '/admin/konten',
            submit: 'Anlegen',
            fields: [
                {
                    name: 'email',
                    label: 'E-Mail',
                    type: 'email',
                    required: true,
                },
                ...fields,
            ],
            initial: { functions: [], sites: [] },
        });
    const edit = (user: User) =>
        setForm({
            title: `${user.name} bearbeiten`,
            url: `/admin/konten/${user.id}`,
            method: 'put',
            submit: 'Speichern',
            fields,
            initial: {
                name: user.name,
                role: user.role,
                functions: user.functions,
                sites: user.sites,
            },
            payload: (values) => ({
                ...values,
                lock_version: user.lock_version,
            }),
        });
    const act = (user: User, action: string) =>
        router.post(
            `/admin/konten/${user.id}/${action}`,
            {},
            { preserveScroll: true },
        );
    const reset = (user: User) =>
        setForm({
            title: 'Passwort zurücksetzen',
            description: `${user.name} erhält ein neues Passwort und richtet den zweiten Faktor neu ein.`,
            url: `/admin/konten/${user.id}/reset`,
            submit: 'Zurücksetzen',
            tone: 'destructive',
        });

    return (
        <AppLayout
            title="Konten"
            description="Lokale Konten, bis die Anmeldung über EduKSX-Ident kommt."
            actions={<Button onClick={create}>Konto anlegen</Button>}
        >
            {password ? (
                <Alert
                    variant="warning"
                    title={`Passwort für ${password.email}`}
                    announce
                >
                    <p className="mb-2">
                        Es erscheint nur jetzt. Bitte persönlich oder über einen
                        sicheren Weg übergeben, nicht per E-Mail.
                    </p>
                    <Field label="Passwort">
                        <CopyField
                            label="Passwort kopieren"
                            value={password.password}
                        />
                    </Field>
                </Alert>
            ) : null}
            <Table scrollLabel="Konten">
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Rolle</TableHead>
                        <TableHead>Funktionen</TableHead>
                        <TableHead>Letzte Anmeldung</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {users.map((u) => (
                        <TableRow key={u.id}>
                            <TableCell>
                                {u.name}{' '}
                                {u.active ? null : (
                                    <Badge variant="destructive">
                                        gesperrt
                                    </Badge>
                                )}
                                <span className="block text-sm text-muted-foreground">
                                    {u.email}
                                </span>
                            </TableCell>
                            <TableCell>{roles[u.role] ?? u.role}</TableCell>
                            <TableCell>
                                {u.functions.join(', ')}
                                {sites.length > 0 ? (
                                    <span className="block text-sm text-muted-foreground">
                                        {u.sites.length > 0
                                            ? u.sites
                                                  .map(
                                                      (code) =>
                                                          sites.find(
                                                              (s) =>
                                                                  s.code ===
                                                                  code,
                                                          )?.name ?? code,
                                                  )
                                                  .join(', ')
                                            : 'alle Schulhäuser'}
                                    </span>
                                ) : null}
                            </TableCell>
                            <TableCell>
                                {u.last_login_on ? day(u.last_login_on) : 'nie'}
                                {u.two_factor ? null : (
                                    <span className="block text-sm text-muted-foreground">
                                        ohne zweiten Faktor
                                    </span>
                                )}
                            </TableCell>
                            <TableCell>
                                <span className="flex flex-wrap gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        aria-label={`${u.name} ändern`}
                                        onClick={() => edit(u)}
                                    >
                                        Ändern
                                    </Button>
                                    {u.own ? null : (
                                        <>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                aria-label={`Passwort von ${u.name} zurücksetzen`}
                                                onClick={() => reset(u)}
                                            >
                                                Passwort
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                aria-label={`${u.name} ${u.active ? 'sperren' : 'entsperren'}`}
                                                onClick={() =>
                                                    act(
                                                        u,
                                                        u.active
                                                            ? 'lock'
                                                            : 'unlock',
                                                    )
                                                }
                                            >
                                                {u.active
                                                    ? 'Sperren'
                                                    : 'Entsperren'}
                                            </Button>
                                            {u.active ? null : (
                                                <DeleteButton
                                                    size="sm"
                                                    iconOnly
                                                    itemKind="Konto"
                                                    itemName={u.name}
                                                    consequence="Das Konto lässt sich nicht zurückholen. Erledigte Schritte bleiben im Journal der Abläufe."
                                                    onDelete={() =>
                                                        act(u, 'delete')
                                                    }
                                                />
                                            )}
                                        </>
                                    )}
                                </span>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
