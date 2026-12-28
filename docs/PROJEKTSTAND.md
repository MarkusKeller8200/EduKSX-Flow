# EduKSX-Flow – Projektstand

> Stand 2026-12-28: Version 0.1.0 ist veröffentlicht, Arbeiten für 0.2.0 laufen. Kein Echtbetrieb, nur erfundene Daten.

## Umgesetzt

| Bereich | Stand | Seit Version | Konzept |
| --- | --- | --- | --- |
| Abläufe, Aufgaben, Fristen, Eingriffe, Protokolle | 🟢 Erledigt | 0.1.0 | [KONZEPT-FLOW](KONZEPT-FLOW.md) 3.1–3.5 |
| Vorlagen, Bibliothek, Prozesslenkung, Rechtsgrundlagen | 🟢 Erledigt | 0.1.0 | 3.1, 3.6, 3.8 |
| Funktionendiagramm und Kataloge | 🟢 Erledigt | 0.1.0 | 3.7 |
| Auslöser, API, Ereignisse | 🟢 Erledigt | 0.1.0 | 3.3, 7 |
| Anmeldung, Administration, öffentliche Seiten | 🟢 Erledigt | 0.1.0 | 5, 7 |
| Angaben berichtigen, Schrittart «Formular» | 🟢 Erledigt | 0.1.0 | 3.1, 3.4 |
| Schulhäuser | 🟢 Erledigt | 0.1.0 | 3.7 |
| Hinweise an Funktionspostfächer, ausgeschaltet | 🟢 Erledigt | 0.1.0 | 3.3 |
| Sammelstart | 🟢 Erledigt | 0.1.0 | 3.2 |
| Auffälligkeiten im Funktionendiagramm | 🟢 Erledigt | 0.1.0 | 3.7 |
| Passkey und «Mein Konto» | 🟢 Erledigt | 0.1.0 | 8 (G-05) |
| Nachweise zu den Prüfpunkten, tägliche Sicherung, Wiederherstellung | 🟢 Erledigt | 0.1.0 | 8 |
| Docker-Image und Script | 🟢 Erledigt | 0.1.0 | – |

## Offen bzw. geplant

| Punkt | Warum | Status |
| --- | --- | --- |
| Aufrufe an echte Module (#60) | Die anderen Module melden noch keine Vorgänge. Bis dahin erzeugt die Simulation erfundene Ergebnisse, in Produktion erfasst eine Person die Rückmeldung. | Offen |
| Passkey als Pflicht, Notfallkonten (#61) | AN13; braucht einen Mailversand für die Wiederherstellung | Offen |
| Anmeldung über den Mandanten der Schule (#61) | AN12, vor dem Echtbetrieb | Offen |
| Bausteine `Sitemap` und `RightsOverview` aus `@eduksx/ui` (#59) | Seit `@eduksx/ui` 0.18.0 verfügbar (`RightsOverview` unter `experimental`); Flow nutzt noch die eigene Sitemap. | Offen |
| Stile «Campus» und «Bühne» (#59) | Brauchen die Titelschrift Space Grotesk, die Flow nicht ausliefert. Wählbar sind Klassisch und Clay. | Offen |
| Einbindung von EduKSX-Glossary (MV6) (#60) | Erst nach den Auflagen des Datenschutzes; bewusste Abweichung bis dahin. | Offen |
| Fristen nach Schultagen statt Kalendertagen (FLW-NF-05) (#60) | braucht EduKSX-Planner | Offen |
| Unterschied je Paragraf aus EduKSX-Codex (#60) | braucht Codex #46; heute Meldung von Hand oder über die API | Offen |
| Datenschutz-Folgenabschätzung | Entwurf liegt vor, Prüfung durch Fachperson fehlt (#3) | Offen |
| Fachliche Prüfung der Quellen (FLW-P-01, #57, #58) | Die 44 Schritte sind entschieden ([Prüfliste](PRUEFUNG-QUELLEN.md)). Es fehlen die Gemeinderegel zu den Offerten und die Bestätigung durch eine Fachperson. | In Arbeit |
| Kennzahlen je Vorlage | Umgesetzt (#54, Konzept 3.9). Vor dem Echtbetrieb nehmen Personalvertretung und Datenschutz Stellung (#61). | Im Test |
| Verschlüsselte Sicherung ausserhalb des Servers (#61) | vor dem Echtbetrieb | Offen |
| Angaben für den Server (APP_URL, DEPLOY_HOST, DEPLOY_USER, DEPLOY_PFAD, Deploy-Key) (#61) | erst nötig, wenn Flow auf einem Server läuft | Offen |
| Einstellungen des Repositorys | seit 2026-12-24 gesetzt, auch die Punkte von Hand (#4) | 🟢 Erledigt |

## Technik

- Laravel 13 und PHP 8.5, Oberfläche mit Inertia, React und `@eduksx/ui`. Rechte, Protokolle und API-Regeln aus `eduksx/core`.
- `app/Engine`: Motor und Schnittstelle zu den Modulen (`Gateway`). `app/Actions`: Befehle an Abläufe, gleich für Oberfläche und
  API. `app/Templates`: Prüfung, Vergleich, Freigabe. `app/Access`: wer darf was. `database/data`: Startpaket.
- Eine Liste der Seiten für Navigation, Suche und Sitemap: `resources/js/lib/pages.json`.
- Prüfen: `composer ci:check`; auf GitHub zusätzlich PostgreSQL 18, Start des Images und Barrierefreiheit (`ci.yml`).
