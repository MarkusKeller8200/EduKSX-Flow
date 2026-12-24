import { Badge, ValueBadge } from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import { day, DEADLINE_TYPES } from '@/lib/format';
import type {
    Deadline,
    DeadlineType,
    FlowFunction,
    RunStatus,
    StepStatus,
} from '@/types/flow';

export const STEP_STATUS: Record<StepStatus, [string, BadgeVariant]> = {
    waiting: ['wartet', 'secondary'],
    scheduled: ['geplant', 'secondary'],
    ready: ['zu erledigen', 'info'],
    running: ['läuft', 'info'],
    failed: ['Fehler', 'destructive'],
    done: ['erledigt', 'success'],
    skipped: ['entfällt', 'outline'],
    cancelled: ['abgebrochen', 'outline'],
};

export const RUN_STATUS: Record<RunStatus, [string, BadgeVariant]> = {
    running: ['läuft', 'info'],
    paused: ['pausiert', 'warning'],
    completed: ['abgeschlossen', 'success'],
    cancelled: ['abgebrochen', 'outline'],
};

const DEADLINES: Record<NonNullable<Deadline>, [string, BadgeVariant]> = {
    overdue: ['überfällig', 'destructive'],
    at_risk: ['Frist gefährdet', 'warning'],
    today: ['heute fällig', 'warning'],
    soon: ['bald fällig', 'secondary'],
};

export function StepBadge({ status }: { status: StepStatus }) {
    const [label, variant] = STEP_STATUS[status];

    return <Badge variant={variant}>{label}</Badge>;
}

export function RunBadge({ status }: { status: RunStatus }) {
    const [label, variant] = RUN_STATUS[status];

    return <Badge variant={variant}>{label}</Badge>;
}

export function DeadlineBadge({ deadline }: { deadline: Deadline }) {
    if (deadline === null) return null;
    const [label, variant] = DEADLINES[deadline];

    return <Badge variant={variant}>{label}</Badge>;
}

export function DueOn({
    due_on,
    deadline_type,
}: {
    due_on: string | null;
    deadline_type: DeadlineType;
}) {
    return (
        <>
            <span className="whitespace-nowrap tabular-nums">
                {day(due_on)}
            </span>
            {deadline_type === 'statutory' ? (
                <span
                    className="block text-xs text-muted-foreground"
                    title="Diese Frist gibt das Recht vor."
                >
                    {DEADLINE_TYPES.statutory}
                </span>
            ) : null}
        </>
    );
}

/** Funktion als Kürzel mit Farbe aus dem Katalog; der Name steht im Hinweis und für Screenreader. */
export function FunctionBadge({
    code,
    functions,
    withName = false,
}: {
    code: string;
    functions: FlowFunction[];
    withName?: boolean;
}) {
    const found = functions.find((f) => f.code === code);

    return (
        <span
            title={found?.name}
            className="inline-flex flex-wrap items-center gap-1.5"
        >
            <ValueBadge color={found?.color ?? 'slate'}>{code}</ValueBadge>
            {withName ? (
                <span>{found?.name ?? code}</span>
            ) : (
                <span className="sr-only">{found?.name}</span>
            )}
        </span>
    );
}

export function functionName(code: string, functions: FlowFunction[]): string {
    return functions.find((f) => f.code === code)?.name ?? code;
}
