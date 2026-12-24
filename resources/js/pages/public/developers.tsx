import { CodeBlock } from '@eduksx/ui';
import TextLink from '@/components/text-link';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import type { PublicProps } from '@/types/public';

export default function Developers({ repository }: PublicProps) {
    return (
        <InfoLayout
            title="Entwickler"
            lead="Flow ist ein Modul von EduKSX, gebaut mit Laravel, React, @eduksx/ui und eduksx/core."
        >
            <InfoSection title="Ein Modul anbinden">
                <ol className="list-decimal space-y-2 pl-6">
                    <li>
                        Die Administration von Flow legt unter «Modulzugänge»
                        einen Zugang an und gibt das Token weiter.
                    </li>
                    <li>
                        Das Modul meldet seine Vorgänge und Ereignisse mit{' '}
                        <code>PUT /api/v1/modules/…</code> an.
                    </li>
                    <li>
                        Flow ruft Vorgänge auf. Dauert die Antwort länger,
                        meldet das Modul das Ergebnis später zurück.
                    </li>
                </ol>
                <p>
                    <TextLink href="/api/docs">Beschreibung der API</TextLink>
                </p>
            </InfoSection>
            <InfoSection title="Lokal starten">
                <CodeBlock
                    variant="console"
                    code={`git clone ${repository}\ncd EduKSX-Flow/docker\ndocker compose up -d --build`}
                />
                <p>
                    Unter Windows erledigt das Script{' '}
                    <code>scripts\flow-aktualisieren.cmd</code> alle Schritte.
                </p>
            </InfoSection>
            <InfoSection title="Mitmachen">
                <ul className="list-disc space-y-2 pl-6">
                    <li>
                        <TextLink href={repository} external>
                            Quellcode
                        </TextLink>
                    </li>
                    <li>
                        <TextLink href={`${repository}/issues`} external>
                            Fehler melden
                        </TextLink>
                        , immer ohne echte Personendaten
                    </li>
                    <li>
                        <TextLink
                            href={`${repository}/blob/main/SECURITY.md`}
                            external
                        >
                            Sicherheitslücken vertraulich melden
                        </TextLink>
                    </li>
                </ul>
            </InfoSection>
        </InfoLayout>
    );
}
