# Datenschutz-Folgenabschätzung – Modul `flow`

Entwurf nach der Vorlage der EduKSX-Architektur (Modulvorlage 4.3). Für Schulen im Kanton Zürich gilt zusätzlich die Vorlage
des Kantons. Arbeitshilfe, keine Rechtsberatung. **Noch nicht durch eine Fachperson geprüft**, Issue #3.

Stand: 2026-12-24 · Modulversion: 0.1.0 (Entwicklung)

## 1. Vorhaben

Flow führt wiederkehrende Abläufe einer Schule: wer macht was bis wann, gestützt auf welche Grundlage. Schritte können
Vorgänge in anderen EduKSX-Modulen aufrufen. Welche Daten bearbeitet werden, steht im
[Verzeichnis der Bearbeitungen](DATENSCHUTZ-VERZEICHNIS.md).

## 2. Notwendigkeit und Verhältnismässigkeit

| Frage | Antwort | Status |
| --- | --- | --- |
| Ist jede Angabe nötig? | Jede Vorlage fragt nur ihre Startfelder ab. Flow führt keine Personenstammdaten und keine Dokumente. | Im Test |
| Mildere Lösung? | Fristen für EduKSX-Planner und Ereignisse enthalten Kennungen statt Namen. Namen in Abläufen lassen sich durch Kennungen ersetzen, sobald EduKSX-Connect die Personen führt. | Offen |
| Aufbewahrung | 730 Tage nach Abschluss, einstellbar. Akten gehören in die Geschäftsverwaltung. Das Aufrufprotokoll gehört nicht zum Personaldossier (Entscheid 28.12.2026); eine Fachperson bestätigt es noch. | Offen |
| Daten Minderjähriger? | Ja, in Abläufen zu Lernenden (Eintritt, Austritt, Laufbahn). Gesundheitsangaben gehören nicht in Flow. | Offen |

## 3. Risiken für die Betroffenen

| Risiko | Wahrscheinlichkeit | Schwere | Massnahmen | Restrisiko | Status |
| --- | --- | --- | --- | --- | --- |
| Unbefugter Zugriff innerhalb der Schule | mittel | hoch | Sicht nur für beteiligte Funktionen und zugeteilte Schulhäuser, Test je Rolle | mittel, weil Funktionen von mehreren Personen besetzt sind | Offen |
| Zugriff mit gestohlenem Konto | mittel | hoch | Passkey oder zweiter Faktor für alle, erneute Bestätigung für heikle Aktionen | tief | Im Test |
| Heikle Angaben in Freitexten | hoch | hoch | kurze Felder, Hinweis in der Hilfe; Weisung der Schule nötig | mittel | Offen |
| Leistungsüberwachung von Mitarbeitenden | mittel | mittel | keine Auswertung je Person, Übersicht nur je Funktion; Kennzahlen nur je Vorlage, ab fünf Abläufen und mit festen Zeiträumen (Konzept 3.9) | tief | Im Test |
| Verlust oder Verfälschung | tief | mittel | Sicherung täglich und vor jedem Update, Wiederherstellung getestet, Änderungen protokolliert, Journal nur ergänzbar | mittel, bis die Sicherung ausserhalb des Servers eingerichtet ist | Offen |
| Zu viele Angaben an andere Module | tief | hoch | nur die im Register gemeldeten Angaben je Vorgang | tief | Im Test |

## 4. Ergebnis

- Restrisiko: **offen**, Beurteilung durch eine Fachperson.
- Vorabkontrolle durch die Datenschutzbeauftragte bzw. den Datenschutzbeauftragten: **zu klären** (Issue #3).
- Freigabe durch die Schule: **offen**.

## 5. Verlauf

- 2026-12-24: Massnahmen nachgeführt (Passkey, tägliche Sicherung).
- 2026-12-24: Entwurf angelegt.
