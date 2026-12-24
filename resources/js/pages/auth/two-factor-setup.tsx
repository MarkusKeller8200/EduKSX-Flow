import { router } from '@inertiajs/react';
import { Button, CopyField, Field } from '@eduksx/ui';
import CodeForm from '@/components/code-form';
import TextLink from '@/components/text-link';
import AuthLayout from '@/layouts/auth-layout';

export default function TwoFactorSetup({
    account,
    secret,
    uri,
}: {
    account: string;
    secret: string;
    uri: string;
}) {
    return (
        <AuthLayout title="Zweiten Faktor einrichten">
            <p className="text-sm">
                Flow verlangt beim Anmelden einen zweiten Faktor. Richten Sie
                ihn für <strong className="break-all">{account}</strong> ein.
            </p>
            <ol className="flex list-decimal flex-col gap-6 pl-5 text-sm">
                <li>
                    <p className="mb-2">
                        In einer Authenticator-App (z. B. Microsoft
                        Authenticator, 1Password oder Bitwarden) ein Konto
                        hinzufügen und diesen Schlüssel eingeben:
                    </p>
                    <Field label="Schlüssel">
                        <CopyField label="Schlüssel kopieren" value={secret} />
                    </Field>
                    <p className="mt-2">
                        Auf dem Handy geht auch:{' '}
                        <TextLink href={uri} external>
                            in der App öffnen
                        </TextLink>
                    </p>
                </li>
                <li>
                    <p className="mb-2">Den Code aus der App eingeben:</p>
                    <CodeForm url="/anmelden/zwei-faktor" recovery={false} />
                </li>
            </ol>
            <Button
                variant="link"
                onClick={() => router.post('/anmelden/abbrechen')}
            >
                Abbrechen
            </Button>
        </AuthLayout>
    );
}
