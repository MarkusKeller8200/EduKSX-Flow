import { router, usePage } from '@inertiajs/react';
import {
    APPEARANCE_COMMAND,
    APPEARANCE_DEFAULTS,
    APPEARANCE_STYLES,
    APPEARANCE_THEMES,
    AppearanceButton,
    ColorSchemeToggle,
    CommandPaletteButton,
    ContrastToggle,
    FullscreenButton,
    ModuleSwitcher,
    useColorScheme,
    useContrast,
    useViewWidth,
    ViewAlignToggle,
    ViewWidthToggle,
} from '@eduksx/ui';
import type { CommandItem } from '@eduksx/ui';
import { INFO_PAGES, PAGES, visible } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

/** Campus und Bühne brauchen die Titelschrift Space Grotesk; Flow liefert sie nicht aus. */
const STYLES = APPEARANCE_STYLES.filter((s) =>
    ['klassisch', 'clay'].includes(s.key),
);

/**
 * Werkzeuge der Kopfzeile: Suche nach Seiten, Breite, Farbschema, Kontrast, Erscheinungsbild. Alle Wahlen liegen nur im
 * Browser. Die Suche findet Seiten, keine Abläufe oder Personen.
 */
export default function HeaderTools({
    sideNav = false,
}: {
    /** Seite mit Seitenleiste: «Automatisch» richtet links aus */
    sideNav?: boolean;
}) {
    const { auth, appearance, modules } = usePage<SharedProps>().props;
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
            <span className="hidden gap-2 lg:inline-flex">
                <ViewWidthToggle value={view} onChange={setView} />
                <ViewAlignToggle sideNav={sideNav} />
                <FullscreenButton />
            </span>
            <ColorSchemeToggle value={scheme} onChange={setScheme} />
            <ContrastToggle value={contrast} onChange={setContrast} />
            <AppearanceButton
                defaults={{ ...APPEARANCE_DEFAULTS, theme: appearance.theme }}
                themes={themes}
                styles={STYLES}
            />
            {auth && modules.length > 0 ? (
                <ModuleSwitcher modules={modules} current="flow" />
            ) : null}
        </>
    );
}
