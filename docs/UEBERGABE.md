# Übergabe an einen neuen Chat – EduKSX-Flow

Stand: **2026-12-28** – Version 0.1.0 ist das erste Release.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.
Kopien im Claude-Projekt: `claude/uebergabe.md` und `claude/projektstand.md` – bei jeder Übergabe beide Orte nachführen.

## Start nächster Chat (Übergabe 2026-12-28)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → KONZEPT-FLOW.md.

**Stand Code und CI**

- Das Modul liegt seit 2026-12-24 auf `main` (Pull Request 23). Die Einstellungen des Repositorys sind gesetzt.
- Passkeys gelten nur für die Adresse in `APP_URL`; lokal darum `localhost`, nicht `127.0.0.1`.
- Release 0.1.0: Tag und Release legt `release.yml` an. Das nächste nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check` (unter einer Minute). PostgreSQL, Image und Barrierefreiheit prüft `ci.yml`.
- Neue Versionen von `eduksx/core` schlägt Dependabot als eigenen Pull Request ohne Wartezeit vor (#64). Vor dem Merge Brüche und
  Migrationen in den Versionshinweisen prüfen. Status: Im Test.
- `eduksx/core` 0.19.0: Das Sicherheitsprotokoll verlangt Zweck und Geschäftsnummer (`OverviewController::securityLog()`). Status: Im Test.

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt |
| --- | --- | --- | --- |
| #1 | 0.2.0 | – | Abgleich mit EduKSX-Architektur 0.4.0 |
| #2 | 0.2.0 | – | Administration der Meilensteine (Kanal für Befehle, keine Arbeit) |
| #3 | 0.2.0 | `triage` | Datenschutz-Folgenabschätzung prüfen lassen |
| #24 | 0.2.0 | – | Fremdkomponenten: Änderungen prüfen |
| #51 | 0.2.0 | `_3 Beta-Test` | Quellen und Fristen der 44 Schritte ([Prüfliste](PRUEFUNG-QUELLEN.md)) |
| #54 | 0.2.0 | `_3 Beta-Test` | Kennzahlen je Vorlage (Konzept 3.9) |
| #56 | 0.2.0 | `triage` | Neuerungen für 0.2.0 testen (#51 und #54) |
| #57 | 0.2.0 | `triage` | Gemeinderegel zu den Offerten eintragen; der Text der Regel fehlt noch |
| #58 | 0.2.0 | `triage` | Quellen und Fristen fachlich bestätigen lassen, dazu 10 Schritte der Bibliothek |
| #59 | 0.2.0 | `triage` | Bausteine `Sitemap` und `RightsOverview`, Stile «Campus» und «Bühne» |
| #60 | 0.2.0 | `triage` | Andere EduKSX-Module anbinden |
| #61 | 0.2.0 | `triage` | Voraussetzungen für den Echtbetrieb |
| #69 | 0.2.0 | `triage` | Sicherheitsprotokoll ohne Begründung im Wortlaut |

Alle umgesetzten Issues (#5 bis #22, #29, #30, #32, #33, #35, #37, #39, #41, #42, #47) sind geschlossen und liegen im
Meilenstein 0.1.0; #45 ist geschlossen und liegt in 0.2.0. Die Meilensteine 0.3.0 bis 0.5.0 sind leer.

Schliessen erst nach «getestet ok» bzw. abgehakter Testliste, ohne Status-Label und mit Versions-Meilenstein.

**Aufgaben für die nächste Version:** siehe «Offen bzw. geplant» in [PROJEKTSTAND.md](PROJEKTSTAND.md).

**Abgelegte Dateien aus Chats:** keine

**Hinweise für die Arbeit**

- Nur erfundene Daten: `php artisan flow:demo`. Einmal-Passwort und zweiter Faktor: `flow:konto-anlegen`, `--zuruecksetzen`.
- Zeitsprung zum Testen: Leiste «Simulation» oben (nie in Produktion).
- Neue Seite: Eintrag in `resources/js/lib/pages.json`, sonst schlägt `SitemapTest` fehl.
- Neues oder geändertes Recht: `php artisan eduksx:rollen-rechte` ausführen.
- `.github/workflows/pruefungen.yml` ist ausgeschaltet (`[ci] aktiv = false`), die Prüfungen laufen in `ci.yml`.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-28 – Entscheide per Kachel für 0.2.0

- 44 Schritte mit «ZU PRÜFEN» entschieden und eingetragen (#51); Aufrufprotokoll nicht im Personaldossier (E27, unter Vorbehalt);
  Kennzahlen nur je Vorlage (E28, Konzept 3.9), freigegeben und umgesetzt (#54).
- Abhängigkeiten erneuert (#24), `setup-php` 2.41.0.
- Beide Neuerungen laufen auf dem lokalen Testsystem. Alles Offene steht in den Issues #56 bis #61.

### Sitzung 2026-12-28 – Release 0.1.0

- 27 Issues abgehakt und geschlossen, alle geschlossenen im Meilenstein 0.1.0; offene und nicht zugeordnete in 0.2.0.
- Konzept und Projektstand: umgesetzte Funktionen auf «Erledigt». Prüfpunkte vor dem Echtbetrieb (Abschnitt 8) bleiben
  «Im Test», weil Abnahme bzw. Fachpersonen fehlen.

### Sitzung 2026-12-28 – Blueprint 0.17.0 und UI 0.18.0

- Blueprint 0.17.0 über den Update-PR 46; `@eduksx/ui` von 0.13.0 auf 0.18.0 (#47).
- `resources/views/partials/color-scheme.blade.php` ist eine Kopie von `colorSchemeInitScript()`: bei jedem UI-Update abgleichen.
- Offen: Stile «Campus» und «Bühne» (Schrift Space Grotesk), siehe [PROJEKTSTAND.md](PROJEKTSTAND.md).

### Sitzung 2026-12-24 – Offene Punkte aus dem Konzept

- Passkey (#29); Nachweise zu den Prüfpunkten, Löschung der Konten, tägliche Sicherung, Wiederherstellung (#30).
- Angaben berichtigen (E9, #32) und Schrittart «Formular» (E4, #33).
- Entscheide zu Abschnitt 9; «Schulsozialarbeit» als Funktion (#35).
- Schulhäuser: Konten und Abläufe zuordnen (#37).
- Hinweise an Funktionspostfächer, ausgeschaltet bis ein Mailserver eingetragen ist (#39).
- Sammelstart (E11, #41) und Auffälligkeiten im Funktionendiagramm (E18, #42).
- Offen: Rest aus [KONZEPT-FLOW](KONZEPT-FLOW.md) Abschnitt 9; Prüfpunkte, die auf EduKSX-Planner,
  andere Module oder Fachpersonen warten (Abschnitt 8).
- EduKSX-Core schreibt Passkey-Ereignisse ohne Organisation ins Sicherheitsprotokoll. Flow zeigt sie darum in einer eigenen
  Ansicht «Passkeys und Befehle».

### Sitzung 2026-12-24 – Modul umgesetzt

- Blueprint 0.17.0-beta.1 angewendet, Meilensteine und Issues angelegt, Modul aus dem Prototyp umgesetzt (#5 bis #22).
- Offen: siehe [PROJEKTSTAND.md](PROJEKTSTAND.md).

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- Entscheid 2026-12-23: Steckbrief bestätigt, Blueprint auf `main` angewendet.
- Entscheid 2026-12-24: E4 Schrittart «Formular» ja; E9 Angaben mit Begründung berichtigen; E10 laufende Abläufe bleiben auf
  ihrer Fassung.
- Entscheid 2026-12-24 (Abschnitt 9): Login 21 Tage vor dem Eintritt anlegen, gültig ab 14 Tage davor; Sperre am Tag nach dem
  letzten Arbeitstag; Schlüssel und Geräte bei EduKSX-Shop; Schulsozialarbeit nur als Funktion; Teilaufgaben bleiben in
  EduKSX-Planner.
- Entscheid 2026-12-24: Flow führt Schulhäuser, bis EduKSX-Organization sie übernimmt (E26).
- Entscheid 2026-12-24: E-Mail an Funktionspostfächer in Flow vorbereiten, ohne Namen (E13).
- Entscheid 2026-12-24: Sammelstart (E11) und Prüfung des Funktionendiagramms als Hinweis (E18) umsetzen.
- Entscheid 2026-12-25: kein grafischer Prozessdesigner (E3); ein Termin startet den Ablauf, sobald der erste Schritt fällig wird
  (E7); Unterprozesse nehmen die Fassung bei ihrem Start (E8).
- Entscheid 2026-12-28: Alles bisher Umgesetzte erscheint in 0.1.0; Offenes geht nach 0.2.0.
- Entscheid 2026-12-24: Der Jahreskalender gehört zu EduKSX-Planner, nicht in Flow (E25).
