import { CodeBlock } from '@eduksx/ui';
import { Facts } from '@/components/data-list';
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
            <InfoSection title="Ereignisse von Flow">
                <p>
                    Flow sendet Ereignisse als CloudEvents 1.0 per POST an die
                    Module, die der Betrieb einträgt. Sie enthalten nur
                    Kennungen, nie Namen. Einzelheiten holt das Modul über die
                    API.
                </p>
                <Facts
                    items={[
                        {
                            label: 'flow.operation.invoked',
                            value: 'Ein Vorgang des Moduls ist auszuführen: call_id, operation',
                        },
                        {
                            label: 'flow.run.completed',
                            value: 'Ein Ablauf ist abgeschlossen: run_id, template',
                        },
                        {
                            label: 'flow.step.escalated',
                            value: 'Eine Frist ist überschritten: run_id, step, level',
                        },
                        {
                            label: 'flow.template.review_due',
                            value: 'Eine Vorlage ist zu überprüfen: template, source',
                        },
                    ]}
                />
                <ul className="list-disc space-y-2 pl-6">
                    <li>
                        Der Header <code>EduKSX-Signature</code> beweist die
                        Herkunft: <code>t=…,v1=…</code>, HMAC-SHA256 über
                        «t.Inhalt».
                    </li>
                    <li>
                        Als angenommen gilt jede Antwort 2xx innert 10 Sekunden.
                        Sonst versucht es Flow sechsmal wieder: nach 1, 5 und 15
                        Minuten, dann nach 1, 4 und 12 Stunden.
                    </li>
                    <li>
                        Ein Ereignis kann mehrmals ankommen. Die Kennung{' '}
                        <code>id</code> bleibt gleich, ein zweites Mal
                        ignorieren.
                    </li>
                </ul>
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
