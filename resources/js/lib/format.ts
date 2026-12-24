import type { DeadlineType } from '@/types/flow';

/** Datum JJJJ-MM-TT als TT.MM.JJJJ, ohne Umweg über Zeitzonen. */
export function day(value: string | null | undefined): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? '');

    return match ? `${match[3]}.${match[2]}.${match[1]}` : (value ?? '');
}

export function daysBetween(from: string, to: string): number {
    return Math.round((Date.parse(to) - Date.parse(from)) / 86_400_000);
}

/** Abstand zum Stichtag: «14 Tage vor», «am», «3 Tage nach». */
export function offset(days: number): string {
    if (days === 0) return 'am Stichtag';
    const count = Math.abs(days);

    return `${count} ${count === 1 ? 'Tag' : 'Tage'} ${days < 0 ? 'vor' : 'nach'} Stichtag`;
}

export function plural(count: number, one: string, many: string): string {
    return `${count} ${count === 1 ? one : many}`;
}

export const DEADLINE_TYPES: Record<DeadlineType, string> = {
    statutory: 'gesetzliche Frist',
    internal: 'interne Frist',
    recommendation: 'Empfehlung',
};

/** Suche ohne Rücksicht auf Gross- und Kleinschreibung. */
export function matches(query: string, ...texts: (string | null)[]): boolean {
    const needle = query.trim().toLowerCase();

    return (
        needle === '' ||
        texts.some((text) => text?.toLowerCase().includes(needle))
    );
}

/** Zeitpunkt in Schweizer Zeit. */
export function dateTime(value: string): string {
    return new Intl.DateTimeFormat('de-CH', {
        dateStyle: 'short',
        timeStyle: 'short',
        timeZone: 'Europe/Zurich',
    }).format(new Date(value));
}

export function fileSize(bytes: number): string {
    const units = ['B', 'KB', 'MB', 'GB'];
    let size = bytes;
    let unit = 0;
    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        unit++;
    }

    return `${size.toLocaleString('de-CH', { maximumFractionDigits: 1 })} ${units[unit]}`;
}
