import InfoLayout, { InfoSection } from '@/layouts/info-layout';

const TOPICS = [
    ['aufgaben', 'Aufgaben erledigen'],
    ['starten', 'Ablauf starten'],
    ['ablauf', 'Einem Ablauf folgen'],
    ['eingreifen', 'In einen Ablauf eingreifen'],
    ['vertreten', 'Vertreten und delegieren'],
    ['vorlagen', 'Vorlagen anpassen'],
    ['administration', 'Konten verwalten'],
] as const;

export default function Help() {
    return (
        <InfoLayout
            title="Hilfe"
            lead="Flow führt wiederkehrende Abläufe der Schule: Es zeigt jeder Funktion, was wann zu tun ist, und erinnert an Fristen. Alle Namen in den Bildern sind erfunden."
        >
            <nav aria-label="Themen">
                <ul className="list-disc pl-6">
                    {TOPICS.map(([id, label]) => (
                        <li key={id}>
                            <a href={`#${id}`} className="underline">
                                {label}
                            </a>
                        </li>
                    ))}
                </ul>
            </nav>
            <InfoSection id="aufgaben" title="Aufgaben erledigen">
                <p>
                    Unter «Meine Aufgaben» stehen die Schritte Ihrer aktiven
                    Funktion, die dringendsten zuoberst. Der Knopf rechts
                    erledigt den Schritt; bei einem Entscheid oder Nachweis
                    fragt Flow die nötigen Angaben ab. Haben Sie mehrere
                    Funktionen, wechseln Sie oben zwischen ihnen.
                </p>
                <Picture name="aufgaben" alt="Seite «Meine Aufgaben»" />
            </InfoSection>
            <InfoSection id="starten" title="Ablauf starten">
                <ol className="list-decimal space-y-1 pl-6">
                    <li>«Ablauf starten» öffnen und die Vorlage wählen.</li>
                    <li>
                        Bezeichnung, Stichtag und die übrigen Angaben erfassen.
                    </li>
                    <li>
                        In der Vorschau prüfen, welche Schritte geplant sind und
                        wann sie fällig werden, dann starten.
                    </li>
                </ol>
                <p>
                    Dieselbe Vorlage für mehrere Personen: «Weiteren Ablauf
                    hinzufügen». Jeder Eintrag wird ein eigener Ablauf. Fehlt
                    irgendwo eine Angabe, startet noch keiner.
                </p>
                <Picture
                    name="starten"
                    alt="Formular «Ablauf starten» mit Vorschau der Schritte"
                />
            </InfoSection>
            <InfoSection id="ablauf" title="Einem Ablauf folgen">
                <p>
                    Der Ablauf zeigt Fortschritt, Schritte, Ablaufbild und
                    Journal. Im Ablaufbild hat jede Funktion ihre Bahn. Das
                    Journal hält fest, wer was wann getan hat, und lässt sich
                    nicht ändern.
                </p>
                <Picture
                    name="ablauf"
                    alt="Ablauf mit Fortschritt und Schritten"
                />
            </InfoSection>
            <InfoSection id="eingreifen" title="In einen Ablauf eingreifen">
                <p>
                    Prozessverantwortliche können einen Ablauf pausieren,
                    abbrechen, den Stichtag verschieben, Schritte einfügen oder
                    überspringen. Falsche Angaben, zum Beispiel ein
                    Schreibfehler im Namen, lassen sich mit «Berichtigen»
                    ändern; das gilt für die offenen Schritte. Jeder Eingriff
                    verlangt eine Begründung.
                </p>
            </InfoSection>
            <InfoSection id="vertreten" title="Vertreten und delegieren">
                <p>
                    Eine Stellvertretung gilt für einen Zeitraum und alle
                    Aufgaben einer Funktion. Einen einzelnen Schritt geben Sie
                    mit «Delegieren» weiter; die Verantwortung bleibt bei Ihrer
                    Funktion.
                </p>
            </InfoSection>
            <InfoSection id="vorlagen" title="Vorlagen anpassen">
                <p>
                    Die Schulverwaltung bearbeitet Vorlagen, der Ressortvorstand
                    gibt sie frei. Eine Änderung erzeugt einen Entwurf; bis zur
                    Freigabe gilt die bisherige Fassung. Laufende Abläufe
                    bleiben auf der Fassung, mit der sie gestartet sind.
                </p>
                <Picture name="vorlage" alt="Vorlage mit Ablaufbild" />
            </InfoSection>
            <InfoSection id="passkey" title="Mit Passkey anmelden">
                <p>
                    Mit einem Passkey melden Sie sich mit Fingerabdruck, Gesicht
                    oder PIN Ihres Geräts an, ohne Passwort und Code. Einrichten
                    unter «Mein Konto» im Menü bei Ihrem Namen, am besten auf
                    zwei Geräten.
                </p>
                <p>
                    Ein privates Gerät ist nicht nötig, ein Sicherheitsschlüssel
                    geht auch. Fehlt das Gerät, melden Sie sich mit Passwort und
                    Code an. Fehlt beides, setzt die Administration den Zugang
                    zurück; alle Passkeys des Kontos fallen dabei weg.
                </p>
            </InfoSection>
            <InfoSection id="administration" title="Konten verwalten">
                <p>
                    Unter «Konten» legt die Administration Konten an und weist
                    Rolle und Funktionen zu. Das Passwort erscheint einmal. Vor
                    jeder Änderung verlangt Flow eine frische Bestätigung mit
                    Passkey oder Code.
                </p>
                <p>
                    Hat die Schule mehrere Schulhäuser, erfassen Sie diese unter
                    «Schulhäuser» und teilen sie den Konten zu. Ein Konto sieht
                    dann nur Abläufe seiner Schulhäuser und jene der ganzen
                    Schule. Ohne Zuteilung sieht es alle Schulhäuser.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}

function Picture({ name, alt }: { name: string; alt: string }) {
    return (
        <img
            src={`/hilfe-bilder/${name}.png`}
            alt={alt}
            width={1280}
            height={800}
            loading="lazy"
            className="h-auto w-full rounded-lg border border-border"
        />
    );
}
