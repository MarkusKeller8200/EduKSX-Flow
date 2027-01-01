# Verzeichnis der Bearbeitungen – Modul `flow`

Vorlage aus EduKSX-Architektur (Modulvorlage 4.3). Arbeitshilfe, keine Rechtsberatung. Enthält keine Personendaten.

Stand: 2026-12-24 · Modulversion: 0.1.0 (Entwicklung) · Verantwortlich (Modul): Projektverantwortliche:r · Geprüft durch Fachperson: **offen**

## 1. Angaben zum Modul

| Feld | Inhalt | Status |
| --- | --- | --- |
| Modul | `flow`, EduKSX-Flow | Im Test |
| Betriebsart | eine Schule je Installation | Im Test |
| Verantwortliche (Datenherrschaft) | die Schule bzw. Gemeinde als öffentliches Organ | Offen |
| Auftragsbearbeitungsvertrag | abzuschliessen vor dem Echtbetrieb | Offen |
| Anwendbares Recht | IDG Kanton Zürich | Im Test |
| Höchste Datenklasse | vertraulich; besonders schützenswerte Angaben sind in Freitexten möglich (Personalabläufe, Schullaufbahn) | Offen |
| Folgenabschätzung nötig? | ja, siehe [DATENSCHUTZ-FOLGENABSCHAETZUNG](DATENSCHUTZ-FOLGENABSCHAETZUNG.md) und Issue #3 | Offen |
| Datenort | heute nur lokale Installation mit erfundenen Daten; Betrieb in der Schweiz | Offen |

## 2. Bearbeitungen

| Zweck | Betroffene | Datenkategorien | Tabellen | Empfänger | Löschfrist | Status |
| --- | --- | --- | --- | --- | --- | --- |
| Abläufe planen und führen | Mitarbeitende, Lernende (nur soweit der Ablauf sie betrifft) | Name, Funktion, Daten und Angaben aus den Startfeldern, Ergebnisse der Schritte, Begründungen | `runs`, `run_steps`, `run_journal_entries`, `notices` | Konten mit beteiligter Funktion, Schulverwaltung und Schulleitung | 730 Tage nach Abschluss, Mitteilungen 365 Tage | Im Test |
| Vorgänge in anderen Modulen aufrufen | wie oben | nur die Angaben, die der Vorgang nennt | `operation_calls` | das aufgerufene Modul | mit dem Ablauf | Im Test |
| Kennzahlen je Vorlage (Fristen und Umfang prüfen) | keine: nur Anzahl, Dauer und Anteil je Vorlage, ab fünf Abläufen | keine Personendaten im Ergebnis | gerechnet aus `runs` und `run_steps`, nicht gespeichert | wer Vorlagen der ganzen Schule bearbeitet | keine Speicherung | Im Test |
| Ereignisse melden | – | nur Kennungen, keine Namen | `outgoing_events` | eingetragene Module | 30 Tage | Im Test |
| Anmeldung und Rechte | Mitarbeitende mit Konto | Name, E-Mail, Rolle, Funktionen, Tag der letzten Anmeldung; Passkeys mit Bezeichnung des Geräts und öffentlichem Schlüssel, nie Fingerabdruck oder Gesicht | `users`, `sessions`, `auth_passkeys` | Administration | nach dem Sperren von Hand, spätestens 365 Tage danach | Im Test |
| Nachweis und Sicherheit | Mitarbeitende mit Konto | wer was wann geändert hat | `data_changes`, `security_events` | Administration | nach Vorgabe des Core | Im Test |

Rechtsgrundlage je Ablauf: Sie steht als Quelle bei jedem Schritt der Vorlage. Die fachliche Prüfung ist **offen**
(Prüfpunkte FLW-P-01 und FLW-P-11).

## 3. Bekanntgaben und Unterauftragnehmer

Keine externen Dienste, keine KI-Dienste, keine Schriften oder Scripts von fremden Servern. Ist der Hinweis per E-Mail
eingeschaltet, sendet Flow über den Mailserver der Schule Anzahl und Link an Funktionspostfächer, nie Namen oder Inhalte. Die Seite «Spenden» und andere
Verweise öffnen fremde Seiten erst auf Klick.

## 4. Technische und organisatorische Massnahmen

- Anmeldung mit Passkey oder mit Passwort und zweitem Faktor für alle; heikle Aktionen verlangen eine erneute Bestätigung.
- Rechte je Rolle und je Funktion; Aufgaben und Abläufe sieht nur, wer beteiligt ist, dazu Schulverwaltung und Schulleitung.
  Einem Schulhaus zugeteilte Konten sehen nur dessen Abläufe und jene der ganzen Schule.
- Trennung der Organisationen in jeder Abfrage, mit Test über zwei Organisationen.
- Protokolle ohne Feldwerte: Das Zugriffsprotokoll enthält weder Abfragen noch Referrer, Datenbankfehler keine Werte.
- Das Sicherheitsprotokoll öffnet nur mit Recht, Zweck und Geschäftsnummer; jede Ansicht steht mit beidem im Protokoll.
- Auskunft an eine Person nur mit Recht, Bestätigung und Geschäftsnummer; protokolliert wird die Zahl der Treffer, nicht der Name.

## 5. Rechte der Betroffenen

| Recht | Umsetzung im Modul | Status |
| --- | --- | --- |
| Auskunft | Administration › Auskunft an Personen, Datei zum Herausgeben | Im Test |
| Berichtigung | Angaben im laufenden Ablauf berichtigen, mit Begründung (E9). Ältere Mitteilungen und Aufrufe behalten den alten Wert bis zur Löschfrist; abgeschlossene Abläufe sind nicht änderbar | Im Test |
| Löschung | nach Frist automatisch; Konten auch vorzeitig unter Administration › Konten, Abläufe vorzeitig noch nicht | In Arbeit |
| Einschränkung | Ablauf pausieren; ein eigenes Merkmal fehlt | Offen |

## 6. Verlauf

- 2026-12-24: Berichtigung im laufenden Ablauf.
- 2026-12-24: Passkeys, Löschung der Konten.
- 2026-12-24: angelegt.
