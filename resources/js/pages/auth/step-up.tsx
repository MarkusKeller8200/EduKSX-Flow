import CodeForm from '@/components/code-form';
import PasskeyButton from '@/components/passkey-button';
import AuthLayout from '@/layouts/auth-layout';

export default function StepUp({ passkey }: { passkey: boolean }) {
    return (
        <AuthLayout title="Aktion bestätigen">
            <p className="text-sm">
                Änderungen an Konten, Passkeys und in der Administration
                verlangen eine frische Bestätigung. Sie gilt danach einige
                Minuten.
            </p>
            {passkey ? (
                <PasskeyButton url="/bestaetigen/passkey">
                    Mit Passkey bestätigen
                </PasskeyButton>
            ) : null}
            <CodeForm url="/bestaetigen" />
        </AuthLayout>
    );
}
