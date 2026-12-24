import { useForm } from '@inertiajs/react';
import { Button, Card, CardContent, CardHeader } from '@eduksx/ui';
import { FormControl } from '@/components/form-dialog';
import type { FormField, Value } from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';

type Setting = {
    key: string;
    label: string;
    type: string;
    hint: string;
    min: number | null;
    max: number | null;
    options: Record<string, string> | string[] | null;
    value: string | number | boolean;
    locked: boolean;
};

function control(s: Setting): FormField {
    const options = Object.entries(s.options ?? {}).map(([key, label]) => ({
        value: Array.isArray(s.options) ? label : key,
        label,
    }));

    return {
        name: s.key,
        label: s.label,
        hint: [
            s.hint,
            s.type === 'int' && s.min !== null && s.max !== null
                ? `${s.min} bis ${s.max}.`
                : '',
        ]
            .filter((t) => t !== '')
            .join(' '),
        type:
            s.type === 'bool'
                ? 'checkbox'
                : s.type === 'int'
                  ? 'number'
                  : options.length > 0
                    ? 'select'
                    : 'text',
        options,
    };
}

export default function SettingsPage({
    groups,
}: {
    groups: { label: string; settings: Setting[] }[];
}) {
    const all = groups.flatMap((g) => g.settings);
    const form = useForm<{ values: Record<string, Value> }>({
        values: Object.fromEntries(all.map((s) => [s.key, s.value])),
    });
    const errors = form.errors as Record<string, string | undefined>;

    return (
        <AppLayout
            title="Einstellungen"
            description="Betreiber, Aufbewahrung, Automatik und Verweise in der Fusszeile."
        >
            <form
                noValidate
                className="flex max-w-3xl flex-col gap-6"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put('/admin/einstellungen', { preserveScroll: true });
                }}
            >
                {groups.map((group) => (
                    <Card key={group.label}>
                        <CardHeader title={group.label} />
                        <CardContent className="flex flex-col gap-4">
                            {group.settings.map((s) =>
                                s.locked ? (
                                    <p key={s.key} className="text-sm">
                                        {s.label}: {String(s.value)}
                                        <span className="block text-muted-foreground">
                                            Vom Betrieb festgelegt, hier nicht
                                            änderbar.
                                        </span>
                                    </p>
                                ) : (
                                    <FormControl
                                        key={s.key}
                                        field={control(s)}
                                        value={form.data.values[s.key]}
                                        error={errors[s.key]}
                                        onChange={(value) =>
                                            form.setData('values', {
                                                ...form.data.values,
                                                [s.key]: value,
                                            })
                                        }
                                    />
                                ),
                            )}
                        </CardContent>
                    </Card>
                ))}
                <div>
                    <Button type="submit" loading={form.processing}>
                        Speichern
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
