import {
    Badge,
    Progress,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { DeadlineBadge, RunBadge, StepBadge } from '@/components/badges';
import TextLink from '@/components/text-link';
import { day } from '@/lib/format';
import type { RunSummary } from '@/types/flow';

export default function RunTable({ runs }: { runs: RunSummary[] }) {
    return (
        <Table scrollLabel="Abläufe">
            <TableHeader>
                <TableRow>
                    <TableHead>Ablauf</TableHead>
                    <TableHead>Stichtag</TableHead>
                    <TableHead>Fortschritt</TableHead>
                    <TableHead>Nächster Schritt</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {runs.map((run) => (
                    <TableRow key={run.id}>
                        <TableCell className="min-w-48">
                            <TextLink href={`/ablaeufe/${run.id}`}>
                                <span className="font-medium">
                                    {run.subject}
                                </span>
                            </TextLink>
                            <span className="block text-sm text-muted-foreground">
                                {run.number} · {run.title}
                                {run.site_name ? ` · ${run.site_name}` : ''}
                            </span>
                            <span className="flex flex-wrap gap-1">
                                {run.trigger ? (
                                    <Badge
                                        variant="outline"
                                        title={run.trigger}
                                    >
                                        automatisch gestartet
                                    </Badge>
                                ) : null}
                                {run.parent_run_id ? (
                                    <Badge variant="outline">
                                        Unterprozess
                                    </Badge>
                                ) : null}
                            </span>
                        </TableCell>
                        <TableCell>
                            <span className="tabular-nums">
                                {day(run.reference_on)}
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                {run.reference_label}
                            </span>
                        </TableCell>
                        <TableCell className="min-w-36">
                            <Progress
                                label={`${run.steps_done} von ${run.steps_total}`}
                                value={run.steps_done}
                                max={run.steps_total}
                            />
                        </TableCell>
                        <TableCell className="min-w-52">
                            {run.status !== 'running' ? (
                                <RunBadge status={run.status} />
                            ) : null}
                            {run.ended_on ? (
                                <span className="ml-2 tabular-nums">
                                    {day(run.ended_on)}
                                </span>
                            ) : null}
                            {run.next ? (
                                <>
                                    <span className="block">
                                        {run.next.title}
                                    </span>
                                    <span className="mt-1 flex flex-wrap items-center gap-1 text-sm text-muted-foreground">
                                        {run.next.role} · {day(run.next.due_on)}
                                        {run.next.deadline ? (
                                            <DeadlineBadge
                                                deadline={run.next.deadline}
                                            />
                                        ) : (
                                            <StepBadge
                                                status={run.next.status}
                                            />
                                        )}
                                    </span>
                                </>
                            ) : null}
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
