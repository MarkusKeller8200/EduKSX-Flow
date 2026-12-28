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
    const state = (task: Task) => (
        <span className="flex flex-wrap gap-1">
            <StepBadge status={task.status} />
            <DeadlineBadge deadline={task.deadline} />
        </span>
    );
    const buttons = (task: Task) =>
        actions ? (
            <StepActions
                runId={task.run.id}
                step={task}
                functions={functions}
            />
        ) : null;

    return (
        <Table scrollLabel={label}>
            <TableHeader>
                <TableRow>
                    <TableHead>Schritt</TableHead>
                    <TableHead>Frist</TableHead>
                    <TableHead className="max-md:hidden">Stand</TableHead>
                    {actions ? (
                        <TableHead className="max-md:hidden">Aktion</TableHead>
                    ) : null}
                </TableRow>
            </TableHeader>
            <TableBody>
                {tasks.map((task) => (
                    <TableRow key={task.id}>
                        <TableCell className="md:min-w-56">
                            <span className="font-medium">{task.title}</span>
                            <span className="block text-sm">
                                <TextLink href={`/ablaeufe/${task.run.id}`}>
                                    {task.run.subject} · {task.run.title}
                                    {task.run.site_name
                                        ? ` · ${task.run.site_name}`
                                        : ''}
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
                            {/* Auf dem Telefon ohne seitliches Schieben bedienbar */}
                            <span className="mt-2 grid gap-2 md:hidden">
                                {state(task)}
                                {buttons(task)}
                            </span>
                        </TableCell>
                        <TableCell>
                            <DueOn {...task} />
                        </TableCell>
                        <TableCell className="max-md:hidden">
                            {state(task)}
                        </TableCell>
                        {actions ? (
                            <TableCell className="max-md:hidden">
                                {buttons(task)}
                            </TableCell>
                        ) : null}
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
