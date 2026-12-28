import { Head, usePage } from '@inertiajs/react';
import { AppHeader } from '@eduksx/ui';
import type { ReactNode } from 'react';
import Footer from '@/components/footer';
import HeaderTools from '@/components/header-tools';
import TextLink from '@/components/text-link';
import type { SharedProps } from '@/types/shared';

/** Rahmen der öffentlichen Seiten: ohne Anmeldung lesbar, ohne Personendaten. */
export default function InfoLayout({
    title,
    lead,
    wide = false,
    children,
}: {
    title: string;
    lead?: string;
    /** breite Seiten, z. B. mit Tabellen */
    wide?: boolean;
    children: ReactNode;
}) {
    const { auth } = usePage<SharedProps>().props;
    const width = wide ? 'max-w-6xl' : 'max-w-3xl';

    return (
        <div className="flex min-h-screen flex-col">
            <Head title={title} />
            <AppHeader product="Flow" currentModule="flow" homeUrl="/">
                <HeaderTools />
            </AppHeader>
            <main
                id="inhalt"
                className={`mx-auto flex w-full flex-1 flex-col gap-8 p-6 ${width}`}
            >
                <header className="flex flex-col gap-2">
                    <p className="text-sm">
                        <TextLink href={auth ? '/' : '/anmelden'}>
                            {auth ? 'Zur Übersicht' : 'Zur Anmeldung'}
                        </TextLink>
                    </p>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    {lead ? (
                        <p className="text-muted-foreground">{lead}</p>
                    ) : null}
                </header>
                {children}
            </main>
            <Footer widthClassName={width} />
        </div>
    );
}

export function InfoSection({
    id,
    title,
    children,
}: {
    id?: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <section id={id} className="flex scroll-mt-20 flex-col gap-3">
            <h2 className="text-lg font-semibold">{title}</h2>
            {children}
        </section>
    );
}
