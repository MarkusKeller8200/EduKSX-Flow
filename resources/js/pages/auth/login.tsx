import { router } from '@inertiajs/react';
import { LoginForm } from '@eduksx/ui';
import PasskeyButton from '@/components/passkey-button';
import AuthLayout from '@/layouts/auth-layout';

export default function Login() {
    return (
        <AuthLayout title="Anmelden">
            <PasskeyButton url="/anmelden/passkey">
                Mit Passkey anmelden
            </PasskeyButton>
            <LoginForm
                userLabel="E-Mail"
                submitLabel="Weiter"
                onSubmit={({ benutzer, passwort }) =>
                    new Promise((resolve) => {
                        router.post(
                            '/anmelden',
                            { email: benutzer, password: passwort },
                            {
                                onError: (errors) =>
                                    resolve(Object.values(errors)[0]),
                                onFinish: () => resolve(),
                            },
                        );
                    })
                }
            />
            <p className="text-sm text-muted-foreground">
                Passwort vergessen? Die Administration Ihrer Schule setzt es
                zurück.
            </p>
        </AuthLayout>
    );
}
