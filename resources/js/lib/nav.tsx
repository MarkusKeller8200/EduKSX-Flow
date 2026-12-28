import type { NavGroup } from '@eduksx/ui';
import {
    AlarmClock,
    Award,
    FileText,
    History,
    KeyRound,
    Layers,
    LayoutDashboard,
    Library,
    ListChecks,
    Map as MapIcon,
    Play,
    Plug,
    Scale,
    School,
    ScrollText,
    Search,
    Server,
    Settings,
    Shield,
    Table2,
    UserCheck,
    Users,
    Workflow,
    Zap,
} from '@eduksx/ui/lucide';
import type { ComponentType } from 'react';
import pages from '@/lib/pages.json';
import type { Auth, Rule } from '@/types/shared';

/**
 * Alle Seiten aus einer Quelle (`pages.json`): Menü, Suche und Sitemap. Dass keine Seite fehlt, prüft SitemapTest.
 */
export type Page = {
    id: string;
    path: string;
    label: string;
    group: string;
    icon?: string;
    /** nötiges Recht; null = für alle Angemeldeten; fehlt = nicht im Menü */
    ability?: Rule | null;
    /** Weg dorthin, wenn die Seite nicht im Menü steht */
    via?: string;
};

const ICONS: Record<string, ComponentType<{ className?: string }>> = {
    AlarmClock,
    Award,
    FileText,
    History,
    KeyRound,
    Layers,
    LayoutDashboard,
    Library,
    ListChecks,
    Map: MapIcon,
    Play,
    Plug,
    Scale,
    School,
    ScrollText,
    Search,
    Server,
    Settings,
    Shield,
    Table2,
    UserCheck,
    Users,
    Workflow,
    Zap,
};

/** Kurzwort unter dem Symbol der eingeklappten Seitenleiste, wo der Name zu lang ist */
const SHORT: Record<string, string> = {
    Organisation: 'Schule',
    Administration: 'Admin',
};

export const PAGES = pages as Page[];

export const INFO_PAGES = PAGES.filter((p) => p.group === 'Info' && !p.via);

export function visible(page: Page, auth: Auth | null): boolean {
    return page.ability ? (auth?.can[page.ability] ?? false) : true;
}

function icon(name: string | undefined) {
    const Icon = ICONS[name ?? ''];

    return Icon ? <Icon className="size-4" aria-hidden /> : undefined;
}

export function navGroups(auth: Auth | null): NavGroup[] {
    const groups: NavGroup[] = [];
    for (const page of PAGES) {
        if (page.ability === undefined || !visible(page, auth)) continue;
        const link = {
            id: page.id,
            label: page.label,
            href: page.path,
            icon: icon(page.icon),
        };
        const group = groups.find((g) => g.id === page.group);
        if (page.group === page.label) {
            groups.push({ ...link, id: page.group });
        } else if (group) {
            group.items?.push(link);
        } else {
            groups.push({
                id: page.group,
                label: page.group,
                short: SHORT[page.group],
                icon: icon(page.icon),
                items: [link],
            });
        }
    }

    return groups;
}

/** Aktueller Menüeintrag: die längste Adresse, unter der die Seite liegt. */
export function currentPage(path: string): Page | undefined {
    return PAGES.filter(
        (p) =>
            p.ability !== undefined &&
            (path === p.path ||
                (p.path !== '/' &&
                    p.path !== '/admin' &&
                    path.startsWith(`${p.path}/`))),
    ).sort((a, b) => b.path.length - a.path.length)[0];
}
