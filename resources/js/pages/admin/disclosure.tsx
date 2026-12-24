import { Alert, Button, Field, Input } from '@eduksx/ui';
import { useState } from 'react';
import { Section } from '@/components/data-list';
import AppLayout from '@/layouts/app-layout';
import { plural } from '@/lib/format';
import { postJson } from '@/lib/post-json';

type Result = {
    name: string;
    created_at: string;
    runs: { number: string; title: string; status: string }[];
    accounts: { name: string; email: string }[];
};
type Failure = { message?: string; errors?: Record<string, string[]> };

export default function Disclosure() {
    const [name, setName] = useState('');
    const [reference, setReference] = useState('');
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState<Result | null>(null);
    const [failure, setFailure] = useState<Failure | null>(null);

    const search = async () => {
        setBusy(true);
        const answer = await postJson<Result & Failure>('/admin/auskunft', {
            name,
            reference,
        });
        setBusy(false);
        setResult(answer.ok ? answer.data : null);
        setFailure(
            answer.ok
                ? null
                : (answer.data ?? { message: 'Das hat nicht geklappt.' }),
        );
    };
    const save = () => {
        if (!result) return;
        const url = URL.createObjectURL(
            new Blob([JSON.stringify(result, null, 2)], {
                type: 'application/json',
            }),
        );
        const link = document.createElement('a');
        link.href = url;
        // ohne Namen: Dateinamen landen in Verläufen
        link.download = `auskunft-${reference.replace(/[^\w-]+/g, '-')}.json`;
        link.click();
        URL.revokeObjectURL(url);
    };

    return (
        <AppLayout
            title="Auskunft an Personen"
            description="Stellt zusammen, was Flow zu einer Person enthält. Der Name wird nicht protokolliert, nur die Geschäftsnummer und die Zahl der Treffer."
        >
            <form
                noValidate
                className="flex max-w-xl flex-col gap-4"
                onSubmit={(e) => {
                    e.preventDefault();
                    void search();
                }}
            >
                {failure && !failure.errors ? (
                    <Alert variant="destructive" announce>
                        {failure.message}
                    </Alert>
                ) : null}
                <Field
                    label="Name der Person"
                    required
                    error={failure?.errors?.name?.[0]}
                >
                    <Input
                        value={name}
                        autoComplete="off"
                        onChange={(e) => setName(e.target.value)}
                    />
                </Field>
                <Field
                    label="Geschäftsnummer"
                    required
                    hint="Nummer des Gesuchs"
                    error={failure?.errors?.reference?.[0]}
                >
                    <Input
                        value={reference}
                        onChange={(e) => setReference(e.target.value)}
                    />
                </Field>
                <div>
                    <Button type="submit" loading={busy}>
                        Zusammenstellen
                    </Button>
                </div>
            </form>
            {result ? (
                <Section
                    title={`${plural(result.runs.length, 'Ablauf', 'Abläufe')}, ${plural(result.accounts.length, 'Konto', 'Konten')}`}
                    actions={
                        <Button variant="outline" onClick={save}>
                            Als Datei speichern
                        </Button>
                    }
                >
                    <Alert variant="warning">
                        Vor der Herausgabe prüfen: Personen gleichen Namens
                        aussortieren und Angaben über Dritte schwärzen.
                    </Alert>
                    <ul className="list-disc pl-5 text-sm">
                        {result.runs.map((r) => (
                            <li key={r.number}>
                                {r.number} {r.title}
                            </li>
                        ))}
                        {result.accounts.map((a) => (
                            <li key={a.email}>
                                Konto {a.name}, {a.email}
                            </li>
                        ))}
                    </ul>
                </Section>
            ) : null}
        </AppLayout>
    );
}
