# Datenmodell – EduKSX-Flow

Massgebend sind die Migrationen in `database/migrations/`. Hier steht, wozu die Tabellen dienen, welche Datenklasse sie haben
und wo das Modell bewusst von der Skizze in [KONZEPT-FLOW](KONZEPT-FLOW.md) Abschnitt 7 abweicht.

## Regeln für alle Fachtabellen

- UUID als Schlüssel, `organization_id` in jeder Zeile. Der globale Filter im Modell trennt die Organisationen; ein Test mit
  zwei Organisationen prüft das.
- `lock_version` gegen gleichzeitiges Überschreiben: Die Oberfläche und die API (`If-Match`) melden einen Konflikt.
- CHECK-Regeln für alle festen Wertelisten, auf SQLite und PostgreSQL gleich (`StrictSchema::harden`).
- Änderungen stehen in `data_changes` (wer, wann, alt, neu). Journal, Aufrufprotokoll und Mitteilungen lassen sich nur ergänzen.

## Tabellen

| Tabelle | Zweck | Datenklasse | Löschfrist |
| --- | --- | --- | --- |
| `functions` | Funktionen der Schule mit Gruppe, vorgesetzter Funktion und Funktionspostfach | intern | bleibt, abschaltbar |
| `catalog_entries` | Kompetenzen, Aufgabenbereiche und Schulhäuser | intern | bleibt, abschaltbar |
| `escalation_rules` | Stufen der Eskalation je Fristart | intern | bleibt, abschaltbar |
| `responsibility_tasks` | Funktionendiagramm: Aufgabe, Kompetenz je Funktion mit Merkmalen | intern | bleibt |
| `sources`, `source_changes` | Rechtsgrundlagen und gemeldete neue Fassungen | öffentlich | bleibt |
| `modules`, `module_operations`, `module_events` | Vorgangsregister: was andere Module können und melden | intern | bleibt |
| `templates`, `template_versions`, `template_reviews` | Ablaufvorlagen, freigegebene Fassungen, Reviews | intern | bleibt |
| `runs`, `run_steps` | Abläufe mit Angaben beim Start und Schulhaus, Schritte mit Stand und Ergebnis | vertraulich (Personendaten) | 730 Tage nach Abschluss |
| `run_journal_entries` | Journal je Ablauf | vertraulich (Personendaten) | mit dem Ablauf |
| `operation_calls` | Aufrufprotokoll mit Angaben und Antwort | vertraulich (Personendaten) | mit dem Ablauf |
| `notices` | Mitteilungen an Funktionen | vertraulich (Personendaten) | 365 Tage |
| `trigger_events`, `trigger_keys` | Auslöseprotokoll und Schutz vor doppelten Starts | intern | 365 Tage bzw. mit dem Ablauf |
| `planner_dates` | Kopie der Termine aus EduKSX-Planner, die Flow als Auslöser braucht | intern | 365 Tage nach dem Termin |
| `substitutions` | Stellvertretungen zwischen Funktionen | intern | 365 Tage nach Ende |
| `outgoing_events` | Postausgang an andere Module, nur Kennungen | intern | 30 Tage nach Zustellung |
| `users` | lokale Konten mit Rolle, Funktionen und Schulhäusern | vertraulich (Personendaten) | gesperrt von Hand; danach von Hand oder automatisch 365 Tage nach dem Sperren gelöscht |
| `auth_passkeys` | Passkeys je Konto: Bezeichnung des Geräts, öffentlicher Schlüssel, Zähler; nie Fingerabdruck oder Gesicht | vertraulich (Personendaten) | mit dem Konto |
| `sessions` | laufende Anmeldungen | vertraulich (Personendaten) | mit dem Abmelden, sonst nach Ablauf der Sitzung |
| `received_events` | Kennungen empfangener Ereignisse gegen doppelte Verarbeitung | intern | nach Vorgabe des Core |
| `service_accounts` und Tokens | Zugänge anderer Module, Token nur als Hash | intern | von Hand |
| `command_requests` | offene Anträge für heikle Befehle auf dem Server, mit Auftragsnummer und Kürzel | vertraulich (Personendaten) | höchstens 7 Tage |
| `security_closed_organizations` | Weisung zum Protokoll einer gelöschten Organisation, nur Organisation und Geschäftsnummer | intern | nach Vorgabe des Core |
| `security_events`, `data_changes`, `settings` und weitere aus `eduksx/core` | Sicherheitsprotokoll, Änderungen, Einstellungen | vertraulich | nach Vorgabe des Core |

Die Fristen für Abläufe und Protokolle sind unter Administration › Einstellungen änderbar. `flow:aufraeumen` löscht täglich.
Ein Test vergleicht diese Liste mit der Datenbank: Eine neue Tabelle ohne Löschfrist fällt auf. Was in Sicherungen steht,
verschwindet mit der Sicherung (die letzten zehn je Art).

## Bewusste Abweichungen von der Skizze

| Punkt | Umsetzung | Grund | Status |
| --- | --- | --- | --- |
| Startfelder, Schritte, Auslöser und Prozessverantwortliche einer Vorlage | ein Dokument (`content`, JSON) statt sechs Tabellen | Entwurf und Fassung werden immer als Ganzes gespeichert, verglichen und freigegeben | Im Test |
| `roles` | heisst `functions` | «Rolle» ist das Recht in der Anwendung, «Funktion» die Aufgabe in der Schule | Im Test |
| Kompetenzen, Aufgabenbereiche und Schulhäuser | eine Tabelle `catalog_entries` | gleiche Felder, gleiche Pflege | Im Test |
| Kalender, Ferien, Zeitregeln | nicht in Flow | Entscheid E25, gehört zu EduKSX-Planner | Erledigt 🟢 |
