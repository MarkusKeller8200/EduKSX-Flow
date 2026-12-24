import { Badge } from '@eduksx/ui';
import type { ReactNode } from 'react';
import TextLink from '@/components/text-link';

export type SourceLink = { code: string; title: string; url: string | null };

/** Quellenangabe mit Links auf erfasste Rechtsgrundlagen; «ZU PRÜFEN» ist hervorgehoben. */
export default function SourceText({
    text,
    sources = [],
}: {
    text: string;
    sources?: SourceLink[];
}) {
    if (text === '') return <Badge variant="warning">Quelle fehlt</Badge>;
    const known = [...sources]
        .filter((s) => s.url)
        .sort((a, b) => b.code.length - a.code.length);
    const escape = (code: string) =>
        code.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const pattern = new RegExp(
        `(${['ZU PRÜFEN', ...known.map((s) => `(?<![\\wÄÖÜäöü])${escape(s.code)}(?=[\\s§,;)]|$)`)].join('|')})`,
        'gu',
    );
    const parts: ReactNode[] = [];
    let from = 0;
    for (const match of text.matchAll(pattern)) {
        parts.push(text.slice(from, match.index));
        from = match.index + match[0].length;
        const source = known.find((s) => s.code === match[0]);
        parts.push(
            source?.url ? (
                <TextLink key={match.index} href={source.url} external>
                    {match[0]}
                </TextLink>
            ) : (
                <strong
                    key={match.index}
                    className="font-semibold text-foreground"
                >
                    {match[0]}
                </strong>
            ),
        );
    }

    return (
        <>
            {parts}
            {text.slice(from)}
        </>
    );
}
