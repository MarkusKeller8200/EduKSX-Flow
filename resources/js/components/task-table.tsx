import {
    Badge,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { DeadlineBadge, DueOn, StepBadge } from '@/components/badges';
import StepActions from '@/components/step-actions';
import TextLink from '@/components/text-link';
import type { FlowFunction, Task } from '@/types/flow';

export default function TaskTable({
    tasks,
    functions,
    label,
    actions = true,
}: {
    tasks: Task[];
    functions: FlowFunction[];
    /** Name der Tabelle für Screenreader */
    label: string;
    actions?: boolean;
}) {
    return (
        <Table scrollLabel={label}>
            <TableHeader>
                <TableRow>
                    <TableHead>Schritt</TableHead>
                    <TableHead>Frist</TableHead>
                    <TableHead>Stand</TableHead>
                    {actions ? <TableHead>Aktion</TableHead> : null}
                </TableRow>
            </TableHeader>
            <TableBody>
                {tasks.map((task) => (
                    <TableRow key={task.id}>
                        <TableCell className="min-w-56">
                            <span className="font-medium">{task.title}</span>
                            <span className="block text-sm">
                                <TextLink href={`/ablaeufe/${task.run.id}`}>
                                    {task.run.subject} · {task.run.title}
                                </TextLink>
                            </span>
                            <span className="mt-1 flex flex-wrap gap-1">
                                {task.is_substitute ? (
                                    <Badge variant="info">
                                        in Vertretung für {task.acts_for_name}
                                    </Badge>
                                ) : null}
                                {task.delegated_to ? (
                                    <Badge variant="info">
                                        delegiert von {task.role_name}
                                    </Badge>
                                ) : null}
                            </span>
                            {task.error ? (
                                <span className="block text-sm text-destructive">
                                    {task.error}
                                </span>
                            ) : null}
                        </TableCell>
                        <TableCell>
                            <DueOn {...task} />
                        </TableCell>
                        <TableCell>
                            <span className="flex flex-wrap gap-1">
                                <StepBadge status={task.status} />
                                <DeadlineBadge deadline={task.deadline} />
                            </span>
                        </TableCell>
                        {actions ? (
                            <TableCell>
                                <StepActions
                                    runId={task.run.id}
                                    step={task}
                                    functions={functions}
                                />
                            </TableCell>
                        ) : null}
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
