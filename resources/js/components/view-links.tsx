import { Link } from '@inertiajs/react';
import { cn, TOGGLE_GROUP_CLASSES } from '@eduksx/ui';

/** Umschalter zwischen Ansichten mit eigener Adresse. */
export default function ViewLinks({
    label,
    links,
}: {
    label: string;
    links: { href: string; label: string; current: boolean }[];
}) {
    return (
        <nav
            aria-label={label}
            className={cn(TOGGLE_GROUP_CLASSES, 'max-w-full flex-wrap')}
        >
            {links.map((link) => (
                <Link
                    key={link.href}
                    href={link.href}
                    preserveScroll
                    aria-current={link.current ? 'page' : undefined}
                    className={cn(
                        'rounded-sm px-3 py-1 text-sm whitespace-nowrap focus-visible:outline-2 focus-visible:outline-ring',
                        link.current
                            ? 'bg-background font-medium shadow-xs'
                            : 'text-muted-foreground hover:text-foreground',
                    )}
                >
                    {link.label}
                </Link>
            ))}
        </nav>
    );
}
