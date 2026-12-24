/** Anordnung des Ablaufbilds: Bahnen je Funktion, Spalten nach der Reihenfolge der Schritte. */
export type DiagramNode = {
    code: string;
    role: string;
    predecessors: string[];
    offset_days: number;
};

export const NODE = { width: 190, height: 66, gapX: 34, gapY: 10, lane: 130 };

export type Placed<T> = { step: T; x: number; y: number };
export type Lane = { role: string; y: number; height: number };

export function arrange<T extends DiagramNode>(
    steps: T[],
    order: string[],
): { nodes: Placed<T>[]; lanes: Lane[]; width: number; height: number } {
    const byCode = new Map(steps.map((s) => [s.code, s]));
    const levels = new Map<string, number>();
    // `open` schützt vor Kreisen in Entwürfen
    const level = (code: string, open: Set<string>): number => {
        const known = levels.get(code);
        if (known !== undefined) return known;
        if (open.has(code)) return 0;
        open.add(code);
        const before = (byCode.get(code)?.predecessors ?? []).filter((p) =>
            byCode.has(p),
        );
        const value =
            before.length === 0
                ? 0
                : 1 + Math.max(...before.map((p) => level(p, open)));
        levels.set(code, value);

        return value;
    };
    for (const step of steps) level(step.code, new Set());

    const present = new Set(steps.map((s) => s.role));
    const roles = [
        ...order.filter((r) => present.has(r)),
        ...[...present].filter((r) => !order.includes(r)),
    ];
    const nodes: Placed<T>[] = [];
    const lanes: Lane[] = [];
    let y = 0;
    for (const role of roles) {
        const columns = new Map<number, number>();
        const mine = steps
            .filter((s) => s.role === role)
            .sort((a, b) => a.offset_days - b.offset_days);
        for (const step of mine) {
            const column = levels.get(step.code) ?? 0;
            const row = columns.get(column) ?? 0;
            columns.set(column, row + 1);
            nodes.push({
                step,
                x: NODE.lane + column * (NODE.width + NODE.gapX),
                y: y + NODE.gapY + row * (NODE.height + NODE.gapY),
            });
        }
        const height =
            Math.max(...columns.values()) * (NODE.height + NODE.gapY) +
            NODE.gapY;
        lanes.push({ role, y, height });
        y += height;
    }
    const columns = Math.max(0, ...levels.values()) + 1;

    return {
        nodes,
        lanes,
        width: NODE.lane + columns * (NODE.width + NODE.gapX),
        height: y,
    };
}
