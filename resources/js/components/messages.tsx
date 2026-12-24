import { usePage } from '@inertiajs/react';
import { Alert } from '@eduksx/ui';
import type { SharedProps } from '@/types/shared';

/** Meldung nach einer Aktion: erledigt oder abgelehnt mit Grund. */
export default function Messages() {
    const { flash, errors } = usePage<SharedProps>().props;

    return (
        <>
            {errors.action ? (
                <Alert variant="destructive" announce>
                    {errors.action}
                </Alert>
            ) : null}
            {flash.status ? (
                <Alert variant="success" announce>
                    {flash.status}
                </Alert>
            ) : null}
        </>
    );
}
