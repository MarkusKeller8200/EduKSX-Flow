import {
    Badge,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import TextLink from '@/components/text-link';
import { fieldLabel } from '@/lib/operation-fields';
import { day } from '@/lib/format';

export type Call = {
    id: number;
    day: string;
    title: string;
    operation_key: string;
    parameters: Record<string, string> | null;
    status: 'ok' | 'accepted' | 'callback' | 'failed';
    response: Record<string, string> | null;
    run_id?: string;
    run?: string;
};

export const CALL_STATUS: Record<Call['status'], [string, BadgeVariant]> = {
    ok: ['ausgeführt', 'success'],
    accepted: ['angenommen', 'info'],
    callback: ['Rückmeldung', 'success'],
    failed: ['Fehler', 'destructive'],
};

/** Bezeichnung der Ergebnisse, die Flow selbst setzt */
export function Pairs({
    values,
    labels = {},
}: {
    values: Record<string, unknown> | null;
    /** eigene Bezeichnungen, z. B. die Felder eines Formulars */
    labels?: Record<string, string>;
}) {
    // «done» sagt nichts, was der Stand nicht schon zeigt
    const entries = Object.entries(values ?? {}).filter(
        ([key]) => key !== 'done',
    );

    return entries.length > 0 ? (
        <ul className="text-xs text-muted-foreground">
            {entries.map(([key, value]) => (
                <li key={key} className="wrap-anywhere">
                    {labels[key] ?? fieldLabel(key)}:{' '}
                    {typeof value === 'boolean'
                        ? value
                            ? 'ja'
                            : 'nein'
                        : String(value)}
                </li>
            ))}
        </ul>
    ) : null;
}

export default function CallTable({ calls }: { calls: Call[] }) {
    return (
        <Table scrollLabel="Aufrufe an andere Module">
            <TableHeader>
                <TableRow>
                    <TableHead>Tag</TableHead>
                    <TableHead>Schritt</TableHead>
                    <TableHead>Vorgang und Angaben</TableHead>
                    <TableHead>Ergebnis</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {calls.map((call) => {
                    const [label, variant] = CALL_STATUS[call.status];

                    return (
                        <TableRow key={call.id}>
                            <TableCell className="tabular-nums">
                                {day(call.day)}
                            </TableCell>
                            <TableCell>
                                {call.title}
                                {call.run_id ? (
                                    <span className="block text-sm">
                                        <TextLink
                                            href={`/ablaeufe/${call.run_id}`}
                                        >
                                            {call.run}
                                        </TextLink>
                                    </span>
                                ) : null}
                            </TableCell>
                            <TableCell>
                                <code className="text-xs">
                                    {call.operation_key}
                                </code>
                                <Pairs values={call.parameters} />
                            </TableCell>
                            <TableCell>
                                <Badge variant={variant}>{label}</Badge>
                                <Pairs values={call.response} />
                            </TableCell>
                        </TableRow>
                    );
                })}
            </TableBody>
        </Table>
    );
}
