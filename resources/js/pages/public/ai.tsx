import TextLink from '@/components/text-link';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import type { PublicProps } from '@/types/public';

export default function AiNotes({ repository }: PublicProps) {
    return (
        <InfoLayout title="KI-Hinweise">
            <InfoSection title="In der Anwendung">
                <p>
                    EduKSX-Flow enthält keine künstliche Intelligenz. Fristen,
                    Zuständigkeiten und automatische Schritte folgen festen,
                    nachlesbaren Regeln in den Vorlagen. Keine Angabe geht an
                    einen KI-Dienst.
                </p>
            </InfoSection>
            <InfoSection title="In der Entwicklung">
                <p>
                    Programmcode, Texte und Dokumentation entstehen mit
                    Unterstützung von KI-Werkzeugen, ausschliesslich mit
                    erfundenen Daten. Über die Übernahme entscheidet eine
                    Person; automatische Prüfungen laufen bei jeder Änderung.
                </p>
                <p>
                    <TextLink
                        href={`${repository}/blob/main/AGENTS.md`}
                        external
                    >
                        Regeln für KI-Werkzeuge in diesem Projekt
                    </TextLink>
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
