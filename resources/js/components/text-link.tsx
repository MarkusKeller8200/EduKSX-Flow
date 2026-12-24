import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

const CLASSES =
    'rounded-sm underline underline-offset-4 hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';

export default function TextLink({
    href,
    external = false,
    children,
}: {
    href: string;
    /** fremde Adresse oder Datei: kein Seitenwechsel innerhalb der Anwendung */
    external?: boolean;
    children: ReactNode;
}) {
    return external ? (
        <a href={href} className={CLASSES} rel="noopener noreferrer">
            {children}
        </a>
    ) : (
        <Link href={href} className={CLASSES}>
            {children}
        </Link>
    );
}
