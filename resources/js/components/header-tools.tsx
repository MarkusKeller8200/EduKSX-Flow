import { router, usePage } from '@inertiajs/react';
import {
    APPEARANCE_COMMAND,
    APPEARANCE_DEFAULTS,
    APPEARANCE_THEMES,
    AppearanceButton,
    ColorSchemeToggle,
    CommandPaletteButton,
    ContrastToggle,
    useColorScheme,
    useContrast,
    useViewWidth,
    ViewWidthToggle,
} from '@eduksx/ui';
import type { CommandItem } from '@eduksx/ui';
import { INFO_PAGES, PAGES, visible } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

/**
 * Werkzeuge der Kopfzeile: Suche nach Seiten, Breite, Farbschema, Kontrast, Erscheinungsbild. Alle Wahlen liegen nur im
 * Browser. Die Suche findet Seiten, keine Abläufe oder Personen.
 */
export default function HeaderTools() {
    const { auth, appearance } = usePage<SharedProps>().props;
    const [scheme, setScheme] = useColorScheme();
    const [contrast, setContrast] = useContrast();
    const [view, setView] = useViewWidth();
    const pages = auth
        ? [
              ...PAGES.filter(
                  (p) => p.ability !== undefined && visible(p, auth),
              ),
              ...INFO_PAGES,
          ]
        : INFO_PAGES.filter((p) => p.id !== 'sitemap');
    const items: CommandItem[] = [
        ...pages.map((page, index) => ({
            id: page.id,
            group: 'Seiten',
            label: page.label,
            hint: page.group,
            suggested: index < 5,
            onSelect: () => router.visit(page.path),
        })),
        APPEARANCE_COMMAND,
    ];
    const themes = APPEARANCE_THEMES.filter((t) =>
        appearance.themes.includes(t.key),
    );

    return (
        <>
            <CommandPaletteButton items={items} />
            <ViewWidthToggle
                value={view}
                onChange={setView}
                className="hidden lg:inline-flex"
            />
            <ColorSchemeToggle value={scheme} onChange={setScheme} />
            <ContrastToggle value={contrast} onChange={setContrast} />
            <AppearanceButton
                defaults={{ ...APPEARANCE_DEFAULTS, theme: appearance.theme }}
                themes={themes}
            />
        </>
    );
}
