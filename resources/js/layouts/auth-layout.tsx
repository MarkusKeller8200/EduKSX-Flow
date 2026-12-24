import { Head } from '@inertiajs/react';
import { BrandWordmark } from '@eduksx/ui';
import type { ReactNode } from 'react';
import Footer from '@/components/footer';
import Messages from '@/components/messages';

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
            <main className="mx-auto flex w-full max-w-md flex-1 flex-col gap-6 p-6 pt-12">
                <p>
                    <BrandWordmark brand="education" suffix="Flow" />
                </p>
                <h1 className="text-2xl font-semibold tracking-tight">
                    {title}
                </h1>
                <Messages />
                {children}
            </main>
            <Footer widthClassName="max-w-3xl" />
        </div>
    );
}
