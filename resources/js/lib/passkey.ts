import { postJson } from '@/lib/post-json';

type Answer = {
    next?: string;
    step_up?: string;
    message?: string;
    errors?: Record<string, string[]>;
};

const FAILED =
    'Das hat mit dem Passkey nicht geklappt. Bitte nochmals versuchen oder einen anderen Weg wählen.';

/** Kann dieser Browser Passkeys (WebAuthn mit JSON-Hilfen)? */
export function passkeysSupported(): boolean {
    return (
        typeof window !== 'undefined' &&
        typeof window.PublicKeyCredential === 'function' &&
        typeof PublicKeyCredential.parseRequestOptionsFromJSON === 'function' &&
        typeof PublicKeyCredential.parseCreationOptionsFromJSON === 'function'
    );
}

/** Meldung, wenn der Schritt scheitert; null nach Erfolg (die nächste Seite lädt schon). */
export async function signWithPasskey(url: string): Promise<string | null> {
    return run(url, {}, (options) =>
        navigator.credentials.get({
            publicKey: PublicKeyCredential.parseRequestOptionsFromJSON(
                options as PublicKeyCredentialRequestOptionsJSON,
            ),
        }),
    );
}

export async function createPasskey(label: string): Promise<string | null> {
    return run('/konto/passkeys', { label }, (options) =>
        navigator.credentials.create({
            publicKey: PublicKeyCredential.parseCreationOptionsFromJSON(
                options as PublicKeyCredentialCreationOptionsJSON,
            ),
        }),
    );
}

async function run(
    url: string,
    data: Record<string, unknown>,
    ask: (options: unknown) => Promise<Credential | null>,
): Promise<string | null> {
    const options = await postJson<Answer>(`${url}/optionen`);
    if (!options.ok) return refused(options.data);
    let credential: Credential | null;
    try {
        credential = await ask(options.data);
    } catch (error) {
        // auch ein Abbruch durch die Person oder ein schon vorhandener Passkey
        return (error as DOMException).name === 'InvalidStateError'
            ? 'Auf diesem Gerät ist schon ein Passkey für dieses Konto eingerichtet.'
            : 'Der Vorgang am Gerät wurde abgebrochen oder ist abgelaufen.';
    }
    if (credential === null) return FAILED;
    const answer = await postJson<Answer>(url, {
        ...data,
        credential: JSON.stringify(
            (credential as PublicKeyCredential).toJSON(),
        ),
    });
    if (!answer.ok) return refused(answer.data);
    // ganze Seite neu laden: die Sitzung ist erneuert
    window.location.assign(answer.data?.next ?? '/');

    return null;
}

function refused(answer: Answer | null): string | null {
    if (answer?.step_up) {
        window.location.assign(answer.step_up);

        return null;
    }

    return Object.values(answer?.errors ?? {})[0]?.[0] ?? FAILED;
}
