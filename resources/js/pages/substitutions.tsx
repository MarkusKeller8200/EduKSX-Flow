import { router, usePage } from '@inertiajs/react';
import {
    Badge,
    Button,
    DeleteButton,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import { useState } from 'react';
import { Nothing } from '@/components/data-list';
import FormDialog, { functionOptions } from '@/components/form-dialog';
import type { FormSpec } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import type { FlowFunction } from '@/types/flow';
import type { SharedProps } from '@/types/shared';

type Row = {
    id: string;
    function_name: string;
    substitute_name: string;
    from: string;
    until: string;
    reason: string | null;
    state: 'past' | 'planned' | 'current';
};

const STATES: Record<Row['state'], [string, BadgeVariant]> = {
    current: ['gilt heute', 'success'],
    planned: ['geplant', 'info'],
    past: ['vorbei', 'outline'],
};

export default function Substitutions({
    substitutions,
    functions,
}: {
    substitutions: Row[];
    functions: FlowFunction[];
}) {
    const { auth, today } = usePage<SharedProps>().props;
    const canEdit = auth?.can['substitutions.edit'] ?? false;
    const [form, setForm] = useState<FormSpec | null>(null);
    const create = () =>
        setForm({
            title: 'Stellvertretung erfassen',
            url: '/stellvertretungen',
            submit: 'Erfassen',
            fields: [
                {
                    name: 'function_code',
                    label: 'Abwesende Funktion',
                    type: 'select',
                    required: true,
                    options: functionOptions(functions),
                },
                {
                    name: 'substitute_code',
                    label: 'Stellvertretung',
                    type: 'select',
                    required: true,
                    options: functionOptions(functions),
                },
                {
                    name: 'valid_from',
                    label: 'Von',
                    type: 'date',
                    required: true,
                },
                {
                    name: 'valid_until',
                    label: 'Bis',
                    type: 'date',
                    required: true,
                },
                {
                    name: 'reason',
                    label: 'Anlass',
                    placeholder: 'z. B. Ferien',
                    hint: 'Keine Angaben zur Gesundheit.',
                },
            ],
            initial: { valid_from: today.date },
        });

    return (
        <AppLayout
            title="Stellvertretungen"
            description="Während einer Abwesenheit sieht die Stellvertretung die Aufgaben auch und kann sie erledigen. Das Journal hält fest, wer in Vertretung gehandelt hat."
            actions={
                canEdit ? (
                    <Button onClick={create}>Stellvertretung erfassen</Button>
                ) : null
            }
        >
            {substitutions.length > 0 ? (
                <Table scrollLabel="Stellvertretungen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Abwesend</TableHead>
                            <TableHead>Stellvertretung</TableHead>
                            <TableHead>Zeitraum</TableHead>
                            <TableHead>Anlass</TableHead>
                            <TableHead>Stand</TableHead>
                            {canEdit ? <TableHead>Aktion</TableHead> : null}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {substitutions.map((s) => {
                            const [label, variant] = STATES[s.state];

                            return (
                                <TableRow key={s.id}>
                                    <TableCell>{s.function_name}</TableCell>
                                    <TableCell>{s.substitute_name}</TableCell>
                                    <TableCell className="whitespace-nowrap tabular-nums">
                                        {day(s.from)} bis {day(s.until)}
                                    </TableCell>
                                    <TableCell>{s.reason}</TableCell>
                                    <TableCell>
                                        <Badge variant={variant}>{label}</Badge>
                                    </TableCell>
                                    {canEdit ? (
                                        <TableCell>
                                            <DeleteButton
                                                size="sm"
                                                iconOnly
                                                itemKind="Stellvertretung"
                                                itemName={`${s.function_name}, ${day(s.from)}`}
                                                onDelete={() =>
                                                    router.delete(
                                                        `/stellvertretungen/${s.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            />
                                        </TableCell>
                                    ) : null}
                                </TableRow>
                            );
                        })}
                    </TableBody>
                </Table>
            ) : (
                <Nothing title="Keine Stellvertretung erfasst" />
            )}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </AppLayout>
    );
}
