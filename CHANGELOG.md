# Changelog – EduKSX-Flow

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Neu

- Kennzahlen je Vorlage: abgeschlossene und abgebrochene Abläufe, mittlere Dauer und Anteil fristgerechter Abläufe, ab fünf
  Abläufen und ohne Angaben zu Personen, Funktionen oder Schulhäusern (#54)

### Geändert

- Ablaufvorlagen: Quellen und Fristen von 44 Schritten geklärt, mit Paragraf oder Gemeinderegel. Unveränderte Vorlagen erhalten
  eine neue Version, laufende Abläufe behalten ihre Fassung; bei angepassten zeigt die Bibliothek die Aktualisierung (#51)

### Sicherheit

- Das Sicherheitsprotokoll zeigt Einträge erst, wenn Zweck und Geschäftsnummer angegeben sind. Die Angabe gilt 60 Minuten, und jede Ansicht
  steht mit ihr im Protokoll (KONZEPT-ROLLEN §8g AI3).
- `eduksx/core` auf 0.19.0 (bisher 0.13.0), mit vier Migrationen für Sicherheitsprotokoll und Servicekonten. Sie laufen beim Start.
- `egulias/email-validator` 4.0.7 behebt zwei Sicherheitsmeldungen: eingeschleuste SMTP-Befehle und hohe Rechenlast durch präparierte Adressen.
- Abhängigkeiten erneuert: `eduksx/core` 0.13.0, `web-auth/webauthn-lib` 5.4.2, `nesbot/carbon` 3.17.0 (zwei Sicherheitsmeldungen),
  `vite-plus` 1.12.0 (mit Sicherheitskorrekturen) und PHPUnit 13.5.6 (#24)

## [0.1.0] – 2026-12-28

### In Kürze

Flow hilft der Schule, wiederkehrende Abläufe zu planen und zu erledigen. Jede Person sieht ihre Aufgaben mit Frist.
Diese Version ist zum Ausprobieren gedacht: Bitte nur erfundene Daten verwenden.

### Neu

- Abläufe: Start mit Vorschau, Ablaufmotor mit neun Schrittarten, Zweigen und Unterprozessen, Fristen mit Eskalation, Eingriffe
  mit Begründung, Journal und Aufrufprotokoll (#7, #8, #10, #11, #13)
- Meine Aufgaben, Übersicht je Funktion, Mitteilungen, Stellvertretung und Delegation (#9, #12)
- Ablaufvorlagen mit Prüfung, Freigabe, Versionsvergleich, Ablaufbild und Prozessblatt; Startpaket mit 45 Vorlagen und
  Bibliothek (#14, #15)
- Funktionendiagramm, Kataloge, Rechtsgrundlagen, Reviews und Prozesslandkarte (#16, #17)
- Automatischer Start durch Ereignisse, Termine und abgeschlossene Abläufe (#18)
- API `flow` v1 mit OpenAPI, Vorgangsregister und Ereignissen an andere Module (#19)
- Anmeldung mit lokalem Konto und zweitem Faktor, Administration, Auskunft an Personen, Löschung nach Frist (#6, #21)
- Öffentliche Seiten mit Hilfe, Sitemap (#20)
- Kopfzeile mit Vollbild, Ausrichtung der Seite und Wechsel zu anderen Modulen, Anmeldung mit den Bausteinen aus
  `@eduksx/ui`, Hinweis zu den Daten unter «Rechtliches» (#5, #20)
- Docker-Image «eduksx-flow» und Script `scripts\flow-aktualisieren.cmd` für Merge, Checkout und Ausrollen (#22)
- Anmeldung mit Passkey, auch als zweiter Faktor und zum Bestätigen; Seite «Mein Konto» (#29)
- Tägliche Sicherung (`flow:sichern`) und Script zum Wiederherstellen für SQLite; Konten löschen, gesperrte Konten nach
  365 Tagen automatisch; Beschreibung der Ereignisse auf der Seite «Entwickler» (#30)
- Angaben in einem laufenden Ablauf mit Begründung berichtigen (#32)
- Schrittart «Formular» mit eigenen Feldern (#33)
- Schulhäuser: Abläufe und Konten zuordnen; zugeteilte Konten sehen nur Abläufe ihrer Schulhäuser und der ganzen Schule (#37)
- Hinweise an Funktionspostfächer: höchstens eine E-Mail je Werktag ohne Namen, als Vorgabe ausgeschaltet (#39)
- Sammelstart: eine Vorlage für mehrere Personen auf einmal starten (#41)
- Funktionendiagramm zeigt Auffälligkeiten: fehlender Entscheid, fehlende Ausführung, Konflikt, Funktionstrennung (#42)

### Geändert

- An ein Modul gehen nur noch Angaben, die der Vorgang im Register nennt; die Prüfung der Vorlagen meldet überzählige (#30)
- «Schulsozialarbeit» als Funktion beim Ein- und Austritt von Personal; der EduKSX-Standard «Eintritt» legt das Konto wie
  die eigene Vorlage 21 Tage vorher an (#35)
- Oberfläche mit `@eduksx/ui` 0.18.0: Symbol von Flow oben links, eingeklappte Seitenleiste mit Kurzwort je Hauptmenü,
  Pflichtlinks der Fusszeile in der gemeinsamen Reihenfolge, Stil «Clay» und Modul-Symbole im Fenster «Erscheinungsbild»,
  drei EduKSX-Farben in den Katalogen (#47)

### Behoben

- Gleichzeitige Läufe des Motors stiessen mit SQLite auf eine gesperrte Datenbank (#30)
- Ein fehlerhafter Ablauf hielt alle anderen auf; jetzt wird er übersprungen und gemeldet (#30)
