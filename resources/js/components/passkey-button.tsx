import { Alert, Button } from '@eduksx/ui';
import { Fingerprint } from '@eduksx/ui/lucide';
import { useEffect, useState } from 'react';
import { passkeysSupported, signWithPasskey } from '@/lib/passkey';

/** Knopf für Anmeldung, zweiten Faktor oder Bestätigung mit Passkey; fehlt, wenn der Browser keine Passkeys kennt. */
export default function PasskeyButton({
    url,
    children,
}: {
    url: string;
    children: string;
}) {
    const [supported, setSupported] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    useEffect(() => setSupported(passkeysSupported()), []);
    if (!supported) return null;

    return (
        <div className="flex flex-col gap-3">
            {error ? (
                <Alert variant="destructive" announce>
                    {error}
                </Alert>
            ) : null}
            <Button
                variant="outline"
                loading={busy}
                onClick={async () => {
                    setBusy(true);
                    setError(null);
                    const message = await signWithPasskey(url);
                    setError(message);
                    if (message !== null) setBusy(false);
                }}
            >
                <Fingerprint className="size-4" aria-hidden />
                {children}
            </Button>
            <p className="text-center text-sm text-muted-foreground">oder</p>
        </div>
    );
}
