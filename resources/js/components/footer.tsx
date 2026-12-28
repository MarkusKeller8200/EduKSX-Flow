import { usePage } from '@inertiajs/react';
import { AppFooter } from '@eduksx/ui';
import type { SharedProps } from '@/types/shared';

export default function Footer({
    widthClassName,
}: {
    widthClassName?: string;
}) {
    const { footer } = usePage<SharedProps>().props;

    return (
        <AppFooter
            {...footer}
            stage={footer.stage === 'dev' ? 'DEV' : footer.stage}
            build={footer.build ?? undefined}
            pagesUrl={footer.pagesUrl ?? undefined}
            sponsorUrl={footer.sponsorUrl ?? undefined}
            issuesUrl={footer.issuesUrl ?? undefined}
            widthClassName={widthClassName}
        />
    );
}
