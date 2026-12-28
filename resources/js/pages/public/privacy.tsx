import TextLink from '@/components/text-link';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import type { PublicProps } from '@/types/public';

export default function Privacy({ operator, retention }: PublicProps) {
    const contact = operator.privacy_contact || operator.email;

    return (
        <InfoLayout
            title="Datenschutz"
            lead="Was EduKSX-Flow über Personen speichert, wozu und wie lange."
        >
            <InfoSection title="Verantwortlich">
                <p>
                    {operator.name ||
                        'Die Organisation, die diese Installation betreibt'}
                    {contact ? `, Kontakt: ${contact}` : ''}. Es gilt das Gesetz
                    über die Information und den Datenschutz des Kantons Zürich
                    (IDG).
                </p>
                {operator.privacy_url ? (
                    <p>
                        <TextLink href={operator.privacy_url} external>
                            Datenschutzerklärung der Organisation
                        </TextLink>
                    </p>
                ) : null}
            </InfoSection>
            <InfoSection title="Welche Angaben">
                <ul className="list-disc space-y-2 pl-6">
                    <li>
                        <strong>Abläufe:</strong> Bezeichnung (oft der Name der
                        betroffenen Person), Stichtag und die wenigen Angaben,
                        die der Ablauf braucht, z. B. Funktion oder Pensum. Dazu
                        Entscheide, Bemerkungen und wer was wann erledigt hat.
                    </li>
                    <li>
                        <strong>Konten:</strong> Name, E-Mail, Rolle,
                        Funktionen, Schulhäuser und Tag der letzten Anmeldung.
                    </li>
                    <li>
                        <strong>Passkeys:</strong> Bezeichnung, öffentlicher
                        Schlüssel, Tag der Einrichtung und der letzten Nutzung.
                        Fingerabdruck und Gesicht bleiben auf dem Gerät. Einen
                        synchronisierten Passkey speichert der Anbieter des
                        Geräts, z. B. Apple, Google oder Microsoft.
                    </li>
                    <li>
                        <strong>Protokolle:</strong> Anmeldungen und Änderungen
                        an Konten und Einstellungen.
                    </li>
                </ul>
                <p>
                    Dossiers, Diagnosen und Unterlagen gehören nicht in Flow.
                    Sie bleiben in dem Modul, das sie führt.
                </p>
            </InfoSection>
            <InfoSection title="Wer sieht was">
                <p>
                    Jede Funktion sieht nur Abläufe, an denen sie beteiligt ist.
                    Ist ein Konto Schulhäusern zugeteilt, sieht es nur deren
                    Abläufe und jene der ganzen Schule. Prozessverantwortliche
                    sehen ihre Abläufe ganz. Die Administration sieht Zahlen,
                    keine Inhalte.
                </p>
            </InfoSection>
            <InfoSection title="Weitergabe">
                <p>
                    Flow gibt Angaben nur an die Module weiter, die ein Schritt
                    aufruft, und nur die dafür nötigen. Hinweise per E-Mail
                    gehen, falls eingeschaltet, nur an Funktionspostfächer und
                    nennen keine Namen. Kennzahlen gibt es nur je Vorlage und
                    erst ab fünf Abläufen, nie zu Personen oder Funktionen. Es
                    gibt keine Auswertung durch Dritte, keine Werbung und keine
                    KI-Dienste.
                </p>
            </InfoSection>
            <InfoSection title="Aufbewahrung">
                <ul className="list-disc space-y-2 pl-6">
                    <li>
                        Beendete Abläufe: {retention.runs} Tage, dann gelöscht.
                    </li>
                    <li>
                        Mitteilungen, Auslöseprotokoll und gesperrte Konten:{' '}
                        {retention.logs} Tage.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection title="Cookies">
                <p>
                    Flow setzt nur Cookies, die für die Anmeldung und die
                    gewählte Darstellung nötig sind.
                </p>
            </InfoSection>
            <InfoSection title="Ihre Rechte">
                <p>
                    Sie können Auskunft über Ihre Angaben, deren Berichtigung
                    und, wo zulässig, deren Löschung verlangen
                    {contact ? `: ${contact}` : ' (Kontakt im Impressum)'}.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
