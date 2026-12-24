import { router } from '@inertiajs/react';
import { Button } from '@eduksx/ui';
import CodeForm from '@/components/code-form';
import AuthLayout from '@/layouts/auth-layout';

export default function TwoFactorChallenge({ account }: { account: string }) {
    return (
        <AuthLayout title="Zweiter Faktor">
            <p className="text-sm">
                Anmeldung als <strong>{account}</strong>
            </p>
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
