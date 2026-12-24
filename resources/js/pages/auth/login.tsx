import { useForm } from '@inertiajs/react';
import { Button, Field, Input } from '@eduksx/ui';
import AuthLayout from '@/layouts/auth-layout';

export default function Login() {
    const form = useForm({ email: '', password: '' });

    return (
        <AuthLayout title="Anmelden">
            <form
                noValidate
                className="flex flex-col gap-4"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/anmelden', {
                        onFinish: () => form.reset('password'),
                    });
                }}
            >
                <Field label="E-Mail" required error={form.errors.email}>
                    <Input
                        type="email"
                        autoComplete="username"
                        autoFocus
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                    />
                </Field>
                <Field label="Passwort" required error={form.errors.password}>
                    <Input
                        type="password"
                        autoComplete="current-password"
                        value={form.data.password}
                        onChange={(e) =>
                            form.setData('password', e.target.value)
                        }
                    />
                </Field>
                <Button type="submit" loading={form.processing}>
                    Weiter
                </Button>
            </form>
            <p className="text-sm text-muted-foreground">
                Passwort vergessen? Die Administration Ihrer Schule setzt es
                zurück.
            </p>
        </AuthLayout>
    );
}
