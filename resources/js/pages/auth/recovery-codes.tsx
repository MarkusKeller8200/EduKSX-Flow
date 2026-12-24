import { Link } from '@inertiajs/react';
import { buttonClasses, CodeBlock } from '@eduksx/ui';
import AuthLayout from '@/layouts/auth-layout';

export default function RecoveryCodes({
    codes,
    next,
}: {
    codes: string[];
    next: string;
}) {
    return (
        <AuthLayout title="Wiederherstellungscodes">
            <p className="text-sm">
                Damit melden Sie sich an, wenn das Handy fehlt. Jeder Code gilt
                einmal. Sie erscheinen nur jetzt: ausdrucken oder im
                Passwortmanager ablegen.
            </p>
            <CodeBlock title="Codes" code={codes.join('\n')} />
            <Link href={next} className={buttonClasses()}>
                Ich habe die Codes gesichert
            </Link>
        </AuthLayout>
    );
}
