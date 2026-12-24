import { router } from '@inertiajs/react';
import { Button } from '@eduksx/ui';
import CodeForm from '@/components/code-form';
import PasskeyButton from '@/components/passkey-button';
import AuthLayout from '@/layouts/auth-layout';

export default function TwoFactorChallenge({
    account,
    passkey,
}: {
    account: string;
    passkey: boolean;
}) {
    return (
        <AuthLayout title="Zweiter Faktor">
            <p className="text-sm">
                Anmeldung als <strong>{account}</strong>
            </p>
            {passkey ? (
                <PasskeyButton url="/anmelden/code/passkey">
                    Passkey verwenden
                </PasskeyButton>
            ) : null}
            <CodeForm url="/anmelden/code" submit="Anmelden" />
            <Button
                variant="link"
                onClick={() => router.post('/anmelden/abbrechen')}
            >
                Mit anderem Konto anmelden
            </Button>
        </AuthLayout>
    );
}
