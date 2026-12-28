import { Head } from '@inertiajs/react';
import { AuthLayout as AuthFrame } from '@eduksx/ui';
import type { ReactNode } from 'react';
import Footer from '@/components/footer';
import Messages from '@/components/messages';

/** Rahmen der Anmeldung: Gerüst aus @eduksx/ui, dazu Meldungen und Fusszeile. */
export default function AuthLayout({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <div className="flex min-h-screen flex-col">
            <Head title={title} />
            <main className="flex-1">
                <AuthFrame title={title} brand="education" suffix="Flow">
                    <div className="flex flex-col gap-6">
                        <Messages />
                        {children}
                    </div>
                </AuthFrame>
            </main>
            <Footer widthClassName="max-w-3xl" />
        </div>
    );
}
