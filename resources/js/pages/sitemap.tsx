import { usePage } from '@inertiajs/react';
import { Section } from '@/components/data-list';
import TextLink from '@/components/text-link';
import AppLayout from '@/layouts/app-layout';
import { PAGES, visible } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

export default function Sitemap() {
    const { auth } = usePage<SharedProps>().props;
    const pages = PAGES.filter((p) => visible(p, auth));

    return (
        <AppLayout
            title="Sitemap"
            description="Alle Seiten, die Sie mit Ihrer aktiven Funktion öffnen können."
        >
            <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                {[...new Set(pages.map((p) => p.group))].map((group) => (
                    <Section key={group} title={group}>
                        <ul className="flex flex-col gap-1.5 text-sm">
                            {pages
                                .filter((p) => p.group === group)
                                .map((p) => (
                                    <li key={p.id}>
                                        {p.via ? (
                                            <>
                                                {p.label}
                                                <span className="block text-muted-foreground">
                                                    {p.via}
                                                </span>
                                            </>
                                        ) : (
                                            <TextLink href={p.path}>
                                                {p.label}
                                            </TextLink>
                                        )}
                                    </li>
                                ))}
                        </ul>
                    </Section>
                ))}
            </div>
        </AppLayout>
    );
}
