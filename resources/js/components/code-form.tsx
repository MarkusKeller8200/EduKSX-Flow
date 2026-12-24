import { useForm } from '@inertiajs/react';
import { Button, Field, Input } from '@eduksx/ui';

/** Eingabe des Codes aus der Authenticator-App; das Feld leert sich nach jedem Versuch. */
export default function CodeForm({
    url,
    submit = 'Bestätigen',
    recovery = true,
}: {
    url: string;
    submit?: string;
    /** auch Wiederherstellungscode möglich */
    recovery?: boolean;
}) {
    const form = useForm({ code: '' });

    return (
        <form
            noValidate
            className="flex flex-col gap-4"
            onSubmit={(e) => {
                e.preventDefault();
                form.post(url, { onFinish: () => form.reset('code') });
            }}
        >
            <Field
                label="Code"
                required
                error={form.errors.code}
                hint={
                    recovery
                        ? 'Sechs Ziffern aus der App oder ein Wiederherstellungscode'
                        : 'Sechs Ziffern aus der App'
                }
            >
                <Input
                    autoFocus
                    inputMode={recovery ? 'text' : 'numeric'}
                    autoComplete="one-time-code"
                    value={form.data.code}
                    onChange={(e) => form.setData('code', e.target.value)}
                />
            </Field>
            <Button type="submit" loading={form.processing}>
                {submit}
            </Button>
        </form>
    );
}
