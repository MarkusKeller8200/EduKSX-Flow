import { createInertiaApp } from '@inertiajs/react';
import { NewVersionNotice } from '@eduksx/ui';
import { createRoot } from 'react-dom/client';

const pages = import.meta.glob('./pages/**/*.tsx');

void createInertiaApp({
    resolve: async (name: string) => {
        const load = pages[`./pages/${name}.tsx`];
        if (!load) throw new Error(`Seite fehlt: ${name}`);
        const module = (await load()) as { default: unknown };

        return module.default as never;
    },
    title: (title) => (title ? `${title} – EduKSX-Flow` : 'EduKSX-Flow'),
    strictMode: true,
});

// Hinweis «Neue Version verfügbar»: eigener kleiner Baum, damit ihn Seitenwechsel nicht neu aufbauen
const notice = document.getElementById('new-version');
const meta = document.querySelector<HTMLMetaElement>(
    'meta[name="app-version"]',
);
if (notice && meta?.content) {
    createRoot(notice).render(
        <NewVersionNotice
            current={{
                version: meta.content,
                stage: meta.dataset.stage || undefined,
                build: meta.dataset.build || undefined,
            }}
            url="/version.json"
            enabled={Boolean(meta.dataset.build)}
        />,
    );
}
