import { Badge } from '@eduksx/ui';

type Head = { code: string; title: string };
export type Diff = {
    added: Head[];
    removed: Head[];
    changed: (Head & {
        fields: { key: string; label: string; from: string; to: string }[];
    })[];
};

export function isEmptyDiff(diff: Diff): boolean {
    return diff.added.length + diff.removed.length + diff.changed.length === 0;
}

/** Unterschiede zwischen zwei Fassungen, je Schritt mit altem und neuem Wert. */
export default function DiffList({ diff }: { diff: Diff }) {
    if (isEmptyDiff(diff)) {
        return (
            <p className="text-sm text-muted-foreground">
                Keine Unterschiede in den Schritten.
            </p>
        );
    }

    return (
        <ul className="flex flex-col gap-3 text-sm">
            {diff.added.map((s) => (
                <li key={s.code}>
                    <Badge variant="success">neu</Badge> {s.title}
                </li>
            ))}
            {diff.removed.map((s) => (
                <li key={s.code}>
                    <Badge variant="destructive">entfernt</Badge> {s.title}
                </li>
            ))}
            {diff.changed.map((s) => (
                <li key={s.code}>
                    <Badge variant="warning">geändert</Badge> {s.title}
                    <ul className="mt-1 ml-4 text-muted-foreground">
                        {s.fields.map((f) => (
                            <li key={f.key} className="wrap-anywhere">
                                {f.label}:{' '}
                                <del className="decoration-1">
                                    {f.from || 'leer'}
                                </del>{' '}
                                → <ins>{f.to || 'leer'}</ins>
                            </li>
                        ))}
                    </ul>
                </li>
            ))}
        </ul>
    );
}
