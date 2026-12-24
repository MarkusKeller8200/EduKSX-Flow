import { Head, router, usePage } from '@inertiajs/react';
import {
    BrandWordmark,
    Breadcrumbs,
    Button,
    EduksxIcon,
    NativeSelect,
    PageHeader,
    SidebarLayout,
    SideNav,
    SideNavHeader,
    SideNavUser,
    SideNavVersion,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
    viewWidthClass,
} from '@eduksx/ui';
import type { ReactNode } from 'react';
import Footer from '@/components/footer';
import HeaderTools from '@/components/header-tools';
import InertiaLinks from '@/components/inertia-links';
import Messages from '@/components/messages';
import { day } from '@/lib/format';
import { currentPage, navGroups } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

/** Rahmen der angemeldeten Seiten: Seitenleiste nach Rechten, Pfad, aktive Funktion, Meldungen, Seitenkopf. */
export default function AppLayout({
    title,
    heading,
    description,
    actions,
    children,
}: {
    /** Titel im Browser und im Pfad */
    title: string;
    /** Überschrift, falls sie mehr zeigt als der Titel */
    heading?: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
}) {
    const { url, props } = usePage<SharedProps>();
    const { auth, footer, organization, today } = props;
    const [view] = useViewWidth();
    const [align] = useViewAlign();
    const path = url.split('?')[0];
    const page = currentPage(path);
    const trail = page
        ? [
              ...(page.group === page.label ? [] : [{ label: page.group }]),
              {
                  label: page.label,
                  href: page.path === path ? undefined : page.path,
              },
              ...(page.path === path ? [] : [{ label: title }]),
          ]
        : [{ label: title }];

    return (
        <>
            <Head title={title} />
            <a
                href="#inhalt"
                className="sr-only bg-background text-sm focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-(--layer-dialog) focus:px-3 focus:py-2 focus:shadow-md"
            >
                Zum Inhalt springen
            </a>
            <SidebarLayout
                sheetTitle="Menü"
                header={
                    <InertiaLinks>
                        <SideNavHeader
                            brand={
                                <BrandWordmark
                                    brand="education"
                                    suffix="Flow"
                                />
                            }
                            mark={<EduksxIcon name="flow" size={28} />}
                            organization={organization || undefined}
                            homeHref="/"
                        />
                    </InertiaLinks>
                }
                nav={
                    <InertiaLinks>
                        <SideNav
                            groups={navGroups(auth)}
                            current={
                                page?.group === page?.label
                                    ? page?.group
                                    : page?.id
                            }
                            variant="flaeche"
                            storageKey="flow"
                        />
                    </InertiaLinks>
                }
                footer={
                    <>
                        <SideNavVersion
                            version={footer.version}
                            build={footer.build ?? undefined}
                            stage={
                                footer.stage === 'stabil'
                                    ? undefined
                                    : footer.stage.toUpperCase()
                            }
                            href={footer.versionHref}
                        />
                        {auth ? (
                            <SideNavUser
                                name={auth.user.name}
                                detail={auth.function?.name ?? auth.user.role}
                                items={[
                                    {
                                        id: 'account',
                                        label: 'Mein Konto',
                                        onSelect: () => router.visit('/konto'),
                                    },
                                    {
                                        id: 'help',
                                        label: 'Hilfe',
                                        onSelect: () => router.visit('/hilfe'),
                                    },
                                    {
                                        id: 'sitemap',
                                        label: 'Sitemap',
                                        onSelect: () =>
                                            router.visit('/sitemap'),
                                    },
                                    {
                                        id: 'logout',
                                        label: 'Abmelden',
                                        separatorBefore: true,
                                        onSelect: () =>
                                            router.post('/abmelden'),
                                    },
                                ]}
                            />
                        ) : null}
                    </>
                }
                topbar={
                    <div className="flex min-h-9 flex-wrap items-center justify-between gap-2">
                        <InertiaLinks className="min-w-0">
                            <Breadcrumbs items={trail} />
                        </InertiaLinks>
                        <div className="ml-auto flex min-w-0 flex-wrap items-center justify-end gap-2">
                            <FunctionSwitch />
                            <HeaderTools sideNav />
                        </div>
                    </div>
                }
            >
                <div className="flex min-h-[calc(100dvh-3.25rem)] flex-col">
                    {today.can_simulate ? <TestDay /> : null}
                    <main
                        id="inhalt"
                        className={`flex w-full flex-1 flex-col gap-6 p-4 sm:p-6 ${viewWidthClass(view, false)} ${viewAlignClass(align, true)}`}
                    >
                        <Messages />
                        {auth && auth.function === null ? (
                            <p className="rounded-md border-l-4 border-l-primary bg-muted px-3 py-2 text-sm">
                                Ihrem Konto ist noch keine Funktion zugeteilt.
                                Sie sehen Vorlagen, aber keine Aufgaben. Die
                                Administration teilt Funktionen unter «Konten»
                                zu.
                            </p>
                        ) : null}
                        <PageHeader
                            title={heading ?? title}
                            description={description}
                            actions={actions}
                        />
                        {children}
                    </main>
                    <Footer />
                </div>
            </SidebarLayout>
        </>
    );
}

/** Wer mehrere Funktionen hat, wählt, in welcher er oder sie gerade handelt. */
function FunctionSwitch() {
    const { auth } = usePage<SharedProps>().props;
    if (!auth?.function || auth.functions.length < 2) return null;

    return (
        <NativeSelect
            aria-label="Aktive Funktion"
            className="w-36 sm:w-56"
            value={auth.function.code}
            onChange={(e) => router.post('/funktion', { code: e.target.value })}
        >
            {auth.functions.map((f) => (
                <option key={f.code} value={f.code}>
                    {f.name}
                </option>
            ))}
        </NativeSelect>
    );
}

/** Testtag, nur ausserhalb der Produktion: Fristen, Eskalation und automatische Starts durchspielen. */
function TestDay() {
    const { today } = usePage<SharedProps>().props;
    const go = (step: string) => () =>
        router.post('/testtag', { step }, { preserveScroll: true });

    return (
        <section
            aria-label="Simulation"
            className="flex flex-wrap items-center gap-2 border-b border-border bg-muted px-4 py-2 text-sm sm:px-6"
        >
            <span className="mr-auto">
                Simulation · Heute ist der{' '}
                <strong className="tabular-nums">{day(today.date)}</strong>
                {today.simulated ? ' (Testtag)' : ''}
            </span>
            <Button size="sm" variant="outline" onClick={go('1')}>
                + 1 Tag
            </Button>
            <Button size="sm" variant="outline" onClick={go('7')}>
                + 7 Tage
            </Button>
            <Button size="sm" variant="outline" onClick={go('next')}>
                Nächste Frist
            </Button>
            {today.simulated ? (
                <Button size="sm" variant="ghost" onClick={go('reset')}>
                    Echter Tag
                </Button>
            ) : null}
        </section>
    );
}
