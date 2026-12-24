import { cn } from '@eduksx/ui';
import { functionName } from '@/components/badges';
import { arrange, NODE } from '@/lib/layout-diagram';
import type { DiagramNode } from '@/lib/layout-diagram';
import type { FlowFunction, StepStatus } from '@/types/flow';

export type DiagramStep = DiagramNode & {
    title: string;
    /** zweite Zeile, z. B. Art und Frist */
    note: string;
    status?: StepStatus;
    conditional?: boolean;
};

const TONES: Partial<Record<StepStatus, string>> = {
    done: 'border-success bg-success/10',
    ready: 'border-primary bg-card ring-1 ring-primary',
    running: 'border-primary bg-card',
    failed: 'border-destructive bg-destructive/10',
    skipped: 'border-border bg-muted opacity-70',
    cancelled: 'border-border bg-muted opacity-70',
};

/**
 * Ablaufbild: je Funktion eine Bahn, die Schritte von links nach rechts nach ihrer Reihenfolge. Dieselben Angaben stehen
 * als Tabelle daneben zur Verfügung, darum genügt für Screenreader die Liste der Schritte.
 */
export default function Diagram({
    steps,
    functions,
    onSelect,
}: {
    steps: DiagramStep[];
    functions: FlowFunction[];
    onSelect?: (code: string) => void;
}) {
    const { nodes, lanes, width, height } = arrange(
        steps,
        functions.map((f) => f.code),
    );
    const at = new Map(nodes.map((n) => [n.step.code, n]));

    return (
        // Fokus nötig, damit sich das Bild mit der Tastatur schieben lässt
        // oxlint-disable-next-line jsx-a11y/no-noninteractive-tabindex
        <div
            className="overflow-auto rounded-lg border border-border focus-visible:outline-2 focus-visible:outline-ring"
            tabIndex={0}
            role="region"
            aria-label="Ablaufbild"
        >
            <div className="relative" style={{ width, height }}>
                {lanes.map((lane, index) => (
                    <div
                        key={lane.role}
                        className={cn(
                            'absolute inset-x-0',
                            index % 2 === 1 && 'bg-muted/60',
                        )}
                        style={{ top: lane.y, height: lane.height }}
                    >
                        <div
                            className="sticky left-0 flex h-full flex-col gap-0.5 border-r border-border bg-background/95 p-2 text-xs"
                            style={{ width: NODE.lane - 12, zIndex: 2 }}
                        >
                            <strong>{lane.role}</strong>
                            <span className="text-muted-foreground">
                                {functionName(lane.role, functions)}
                            </span>
                        </div>
                    </div>
                ))}
                <svg
                    aria-hidden
                    className="absolute inset-0 text-muted-foreground"
                    width={width}
                    height={height}
                >
                    <defs>
                        <marker
                            id="arrow"
                            viewBox="0 0 10 10"
                            refX="9"
                            refY="5"
                            markerWidth="6"
                            markerHeight="6"
                            orient="auto"
                        >
                            <path d="M0 0L10 5L0 10z" fill="currentColor" />
                        </marker>
                    </defs>
                    {nodes.flatMap((node) =>
                        node.step.predecessors.map((code) => {
                            const from = at.get(code);
                            if (!from) return null;
                            const x1 = from.x + NODE.width;
                            const y1 = from.y + NODE.height / 2;
                            const x2 = node.x - 2;
                            const y2 = node.y + NODE.height / 2;
                            const middle = (x1 + x2) / 2;

                            return (
                                <path
                                    key={`${code}-${node.step.code}`}
                                    d={`M${x1} ${y1}C${middle} ${y1} ${middle} ${y2} ${x2} ${y2}`}
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth={1.5}
                                    markerEnd="url(#arrow)"
                                />
                            );
                        }),
                    )}
                </svg>
                <ol>
                    {nodes.map(({ step, x, y }) => {
                        const content = (
                            <>
                                <span className="line-clamp-2 font-medium">
                                    {step.title}
                                </span>
                                <span className="truncate text-muted-foreground">
                                    {step.note}
                                </span>
                            </>
                        );
                        const classes = cn(
                            'flex size-full flex-col justify-between rounded-md border px-2 py-1.5 text-left text-xs leading-tight',
                            step.status
                                ? (TONES[step.status] ??
                                      'border-border bg-card')
                                : 'border-border bg-card',
                            step.conditional && 'border-dashed',
                        );

                        return (
                            <li
                                key={step.code}
                                className="absolute"
                                style={{
                                    left: x,
                                    top: y,
                                    width: NODE.width,
                                    height: NODE.height,
                                }}
                            >
                                {onSelect ? (
                                    <button
                                        type="button"
                                        title={step.title}
                                        className={cn(
                                            classes,
                                            'cursor-pointer hover:bg-accent focus-visible:outline-2 focus-visible:outline-ring',
                                        )}
                                        onClick={() => onSelect(step.code)}
                                    >
                                        {content}
                                    </button>
                                ) : (
                                    <div title={step.title} className={classes}>
                                        {content}
                                    </div>
                                )}
                            </li>
                        );
                    })}
                </ol>
            </div>
        </div>
    );
}
