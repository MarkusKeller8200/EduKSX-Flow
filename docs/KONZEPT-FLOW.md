# Konzept: EduKSX-Flow – Abläufe

Stand: 2026-12-28 · Modulschlüssel `flow` · Status: **ENTWURF** · Verantwortlich: Markus Keller

**Verbindlichkeit** (nach [KONZEPT-VORLAGE](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-VORLAGE.md)): **BESCHLOSSEN** = Vorgabe von Markus Keller mit Datum,
**EMPFOHLEN** = Vorschlag, **OFFEN** = vor der Umsetzung zu entscheiden, **ZU PRÜFEN** = Recht, Technik, Lizenz oder Kosten klären.
Der **Status** nennt den Stand der Arbeit: Offen, In Arbeit, Im Test, Erledigt. Ein Konzept ist keine Freigabe: Umgesetzt wird
erst, was als Issue mit `_1 bereit` freigegeben ist.

## 1. Ziel

EduKSX-Flow plant, **wann** etwas zu tun ist, **wer** zuständig ist und **ob** es erledigt wurde. Die Fachmodule entscheiden,
**wie** es ausgeführt wird. Beispiele: Eintritt und Austritt von Mitarbeitenden, Gemeindeversammlung, Sitzungen der Schulbehörde,
Budget und Jahresrechnung, Eintritt von Lernenden, Unfallmeldung, Beschaffung von Geräten.

**Grundsatz (BESCHLOSSEN):** Flow enthält keine Fachlogik anderer Module. Aufrufe laufen nur über das Vorgangsregister.

**Abgrenzung zu EduKSX-Planner (BESCHLOSSEN 24.12.2026):** `planner` führt Jahreskalender, Termine, Ferien und Zeitregeln. Flow führt
die Abläufe, nutzt Termine als Auslöser oder Frist und liefert die Fristen offener Schritte zurück.

**Nichtziele:** kein eigener Kalender (→ `planner`), keine Formulare für Externe (→ `portal`), keine Unterschriften (→ `sign`),
keine technische Synchronisation (→ `connect` und EduKSX-Connectors), keine Personal-, Finanz- oder Dokumentenverwaltung, keine
Rechtsauskunft und keine Leistungsüberwachung von Personen.

## 2. Ablauf

1. **Vorlage erstellen:** Schritte mit Rolle, Frist ab Stichtag (z. B. `T−21`), Vorgängern, Bedingung und Quelle. Ein Schritt kann
   genau einen Vorgang eines anderen Moduls aufrufen.
2. **Prüfen und freigeben:** Flow findet Kreise, fehlende Angaben und unpassende Zuständigkeiten. Die Schulverwaltung bereitet vor,
   der Ressortvorstand gibt frei.
3. **Starten:** von Hand, durch ein Ereignis eines Moduls, durch einen Termin aus `planner` oder nach einem anderen Ablauf. Der
   Ablauf arbeitet mit einer Kopie der Vorlage.
4. **Erledigen:** Jede Person sieht ihre Aufgaben mit Frist. Automatische Schritte laufen von selbst, Fehler lassen sich erneut
   versuchen.
5. **Nachvollziehen:** Journal, Aufrufprotokoll und Reviews halten fest, was wann geschehen ist.

Der Prototyp enthält **45 Vorlagen** in den Gruppen Gemeinde, Schulbehörde, Rechnungsprüfungskommission, Schulleitung, Finanzen,
Lernende, Personal, Infrastruktur und ICT. Sie sind das Startpaket (FLW-F-23).

## 3. Funktionen im Einzelnen

Die Funktionen dieses Abschnitts sind mit Version 0.1.0 umgesetzt; der Status je Anforderung steht in Abschnitt 6.

### 3.1 Arten von Schritten

Jeder Schritt hat eine **Art**. Ohne Angabe gilt wie bisher: mit Vorgang = «Aufruf», sonst «Aufgabe».

| Art | Wer handelt | Ergebnis (Platzhalter) |
|---|---|---|
| Aufgabe | zuständige Rolle meldet erledigt | – |
| Aufruf an Modul | Flow ruft einen Vorgang auf (von Hand bestätigt oder automatisch) | laut Vorgangsregister |
| Genehmigung | zuständige Rolle genehmigt oder lehnt ab, Ablehnung mit Begründung | `{id.entscheid}` |
| Entscheidung | zuständige Rolle wählt eine von mehreren Möglichkeiten | `{id.wahl}` |
| Nachweis | Dokument bzw. Referenz muss hinterlegt werden | `{id.nachweis}` |
| Termin | Termin festhalten (Datum, Ort) | `{id.termin}` |
| Formular | zuständige Rolle füllt die Felder aus, die die Vorlage vorgibt (Text, Zahl, Datum, Auswahl; E4) | `{id.feld}` |
| Warten | Flow wartet bis zur Frist (z. B. Rekursfrist), niemand muss handeln | – |
| Benachrichtigung | Flow informiert Rollen zur Frist, ohne Modulaufruf | – |
| Unterprozess | Flow startet eine andere freigegebene Vorlage und wartet auf deren Abschluss | `{id.ablauf}` |

**Verzweigung:** Eine Bedingung kann auf das Ergebnis eines früheren Schritts verweisen (z. B. `ictsw5.entscheid =
genehmigt`). Der Schritt wartet, bis jener Schritt erledigt ist. Entfällt ein Schritt wegen einer solchen Bedingung,
entfallen auch die Schritte, die **nur** auf ihn warten (der Zweig wird abgeschlossen). Entfällt ein Schritt wegen
eines Kontextfelds, gilt das bisherige Verhalten (Nachfolger laufen weiter).

### 3.2 Auslöser

Eine Vorlage kann Auslöser haben; ausgelöst werden nur **freigegebene** Vorlagen.

| Auslöser | Beispiel im Prototyp |
|---|---|
| Manuell | wie bisher «Ablauf starten» |
| Termin aus `planner` (automatisch) | Ordentliche Schulpflegesitzung, Schulleitungskonferenz: Start, sobald der erste Schritt fällig wird |
| Modul-Ereignis (Datensatz erstellt/geändert, Status geändert) | Anstellung genehmigt → Onboarding; Austritt erfasst → Offboarding; Pensum geändert → Mutation; Lernende erfasst → Eintritt |
| Abschluss eines Ablaufs | Hardwarebeschaffung (unterjährig) abgeschlossen → Investition buchen |

Modul-Ereignisse werden auf der Seite «Auslöser» simuliert. **Doppelte Starts** (gleiche Vorlage, gleiche
Bezeichnung, gleicher Stichtag) werden nicht gestartet, sondern im Auslöseprotokoll vermerkt.

**Sammelstart** (E11): Von Hand startet dieselbe Vorlage für bis zu 30 Personen oder Geschäfte auf einmal. Jeder Eintrag hat
eigene Angaben und wird ein eigener Ablauf; das Schulhaus gilt für alle. Fehlt eine Angabe oder gibt es einen Ablauf schon,
startet keiner. Einen vorhandenen Ablauf bestätigt man je Eintrag. Die API startet weiterhin einzeln.

### 3.3 Fristen und Eskalation

- Jede Frist ist **gesetzlich**, **intern** (Vorgabe) oder **Empfehlung**. Gesetzliche Fristen brauchen eine Quelle mit
  Paragraf bzw. Artikel (Prüfung warnt) und werden früher eskaliert.
- Eskalationsstufen (Annahme im Prototyp):

| Stufe | intern / Empfehlung | gesetzlich | an |
|---|---|---|---|
| 1 Erinnerung | 2 Tage vor Frist | 7 Tage vor Frist | zuständige Rolle |
| 2 überfällig bzw. dringend | Frist | 2 Tage vor Frist | zuständige Rolle |
| 3 Information vorgesetzte Stelle | 2 Tage nach Frist | Frist | vorgesetzte Rolle |
| 4 Eskalation Leitung | 5 Tage nach Frist | 2 Tage nach Frist | Schulpräsidium |

- Auch **blockierte** Schritte (Vorgänger offen, Frist vorbei) werden als «Frist gefährdet» angezeigt.

Die Stufen sind unter «Einstellungen» pflegbar, die vorgesetzte Rolle je Funktion (E6).

**Hinweis per E-Mail:** Eine Funktion kann ein Funktionspostfach haben, nie eine persönliche Adresse. Ist der Versand
eingeschaltet, sendet Flow werktags um 07:00 höchstens eine E-Mail je Funktion. Sie nennt nur die Anzahl neuer Mitteilungen und
den Link zu «Meine Aufgaben», keine Namen und keinen Inhalt. Das Postfach gilt für die Funktion in allen Schulhäusern. Die
Vorgabe ist ausgeschaltet; einschalten geht erst, wenn der Betrieb einen Mailserver eingetragen hat.

### 3.4 Eingriffe in laufende Abläufe

Prozessverantwortliche (je Vorlage festgelegt, E5; Vorgabe Schulverwaltung, Schulleitung, Schulpräsidium) können eingreifen; jeder Eingriff
verlangt eine Begründung und steht im **Journal** des Ablaufs.

- Ablauf pausieren / fortsetzen (keine automatischen Schritte, keine Eskalation während der Pause).
- Ablauf abbrechen: offene Schritte werden abgebrochen, laufende Unterprozesse ebenso; bereits ausgeführte Aufrufe
  werden **nicht** rückgängig gemacht, sondern als Kompensationshinweis aufgelistet.
- Stichtag verschieben: offene Fristen verschieben sich, erledigte Schritte bleiben, Hinweis bei gesetzlichen Fristen.
- Angaben berichtigen (E9): gilt für offene Schritte, Erledigtes bleibt. Schritte, die wegen einer Bedingung entfallen sind,
  werden neu geprüft; laufende Unterprozesse übernehmen die Berichtigung. Das Journal nennt bei Freitext nur das Feld, nie
  den alten Wert. Schon ausgeführte Aufrufe mit dieser Angabe stehen als Hinweis im Journal.
- Schritt überspringen, Schritt wieder öffnen (ein bereits ausgeführter Aufruf wird nicht automatisch wiederholt),
  Zuständigkeit ändern, zusätzlichen Schritt einfügen (nur in diesem Ablauf).

### 3.5 Zusammenarbeit

- **Stellvertretung** während Abwesenheiten: Aufgaben, Hinweise und Eskalationen gehen an die Vertretung.
- **Delegation** einzelner Schritte; die Verantwortung bleibt, «nicht delegierbar» wird beachtet.
- **Vier-Augen-Prinzip:** zweite Prüfung durch eine andere Funktion. **Mehrfachgenehmigung:** alle, Mehrheit oder mindestens n.
- **Übersicht je Rolle:** Entscheide, Eskalationen, gesetzliche Fristen, Fehler und Belastung.

### 3.6 Prozesslenkung und Bibliothek

- **Prozessblatt** je Vorlage: Nummer, Kategorie, Schutzbedarf, Reviewintervall, Gültigkeit, Dokumente.
- **Freigabe** mit Begründung und Versionsverlauf, Reviews nach Intervall, Prozesslandkarte (Führung, Kern, Support).
- **Vorlagenbibliothek** mit Versionsvergleich und Drei-Wege-Abgleich. Lokale Anpassungen werden nie überschrieben, laufende
  Abläufe nie verändert.

### 3.7 Einstellungen und Funktionendiagramm

Kataloge für Kompetenzen, Funktionen, Aufgabenbereiche, Schulhäuser und Eskalation, je mit Kürzel, Bezeichnung, Beschreibung, Tooltip, Farbe und
«Aktiv». Verwendete Einträge lassen sich nur deaktivieren. Zeitpunkte, Intervalle und Perioden gehören mit dem Kalender zu
`planner`. Das Funktionendiagramm trägt je Zuweisung Merkmale (Betragsgrenze, Instanz, Vier-Augen, delegierbar …), die Flow bei
Genehmigungen nutzt.

**Auffälligkeiten** im Funktionendiagramm (E18) stehen als Hinweis bei der Aufgabe und sperren nichts. Es zählen nur aktive
Funktionen und Zuweisungen, deren Befristung nicht abgelaufen ist:

| Hinweis | Wann |
|---|---|
| Fehlender Entscheid | niemand hat `E` oder `G`, oder alle, die entscheiden, haben eine Betragsgrenze |
| Fehlende Ausführung | niemand hat `V`, `A` oder `T` |
| Konflikt | mehrere Funktionen entscheiden auf gleicher Instanz, ohne Betragsgrenze, Bedingung, Geltungsbereich, Gremium oder Klammer |
| Funktionstrennung | eine Funktion vereint Entscheid, Ausführung oder Kontrolle, keine andere entscheidet oder kontrolliert (`E`, `G`, `F`, `Z`, `C`, `P`), und das Vier-Augen-Prinzip fehlt |

**Schulhäuser** sind ein weiterer Katalog, solange kein anderes Modul sie führt (E26):

- Ein Ablauf gehört zu einem Schulhaus oder zur ganzen Schule. Unterprozesse und Folgeabläufe übernehmen das Schulhaus.
- Ein Konto ist keinem, einem oder mehreren Schulhäusern zugeteilt. Ohne Zuteilung gilt es für alle. Mit Zuteilung sieht und
  bearbeitet es nur Abläufe seiner Schulhäuser und jene der ganzen Schule, auch bei Mitteilungen, Protokollen und in der API.
- Die Zuteilung kommt zur Funktion hinzu und ersetzt sie nicht. Vorlagen und Funktionen gelten für die ganze Schule.
- Wer zugeteilt ist, startet Abläufe nur für seine Schulhäuser.
- Prozessverantwortliche ändern das Schulhaus eines laufenden Ablaufs mit Begründung.
- Ein Modul-Ereignis nennt das Schulhaus im Feld `schulhaus` mit dem Kürzel. Fehlt es oder ist es unbekannt, gilt der Ablauf
  für die ganze Schule.
- Ohne erfasste Schulhäuser ändert sich an der Oberfläche nichts.

### 3.8 Rechtsgrundlagen aus EduKSX-Codex

Codex führt Erlasse und Fassungen. Flow speichert je Schritt nur Verweis, Stelle und geprüfte Fassung
(`source_id`, `source_location`, `source_checked_version`). Freitext bleibt für schuleigene Unterlagen.

1. Codex veröffentlicht eine neue Fassung und sendet `codex.act_version.created`.
2. Flow nimmt das Ereignis einmal an (`codex_event_id`).
3. Flow macht den Review der Vorlagen fällig, **deren zitierter Paragraf geändert hat**. Laufende Abläufe bleiben unverändert.
4. Die Prozessverantwortlichen erhalten den Prüfauftrag und führen die geprüfte Fassung nach.

Voraussetzung in Codex: Ereignisse (EduKSX-Codex #46) und Unterschiede je Paragraf. Merkblätter von Behörden stehen in Codex als
Klasse C (ergänzende Quelle).

### 3.9 Kennzahlen je Vorlage

**Status: BESCHLOSSEN 28.12.2026, umgesetzt (#54, Im Test).** Je Vorlage, nie je Person oder Funktion.

Zweck: erkennen, welche Vorlage zu knappe Fristen oder zu viele Schritte hat. Kein Zweck ist, die Arbeit von Personen zu messen.

| Kennzahl je Vorlage | Berechnung | Status |
| --- | --- | --- |
| Abgeschlossene und abgebrochene Abläufe | Anzahl im Zeitraum, nach dem Tag des Abschlusses | Im Test |
| Dauer | mittlerer Wert (Median) der Tage vom Start bis zum Abschluss, ohne abgebrochene Abläufe | Im Test |
| Fristgerechte Abläufe | Anteil der abgeschlossenen Abläufe, in denen kein Schritt nach seiner Frist erledigt wurde | Im Test |

| Regel | Grund | Status |
| --- | --- | --- |
| Keine Werte je Schritt | Ein Schritt gehört zu einer Funktion, und die besetzt oft eine einzige Person. | Im Test |
| Keine Werte je Schulhaus, Konto, Funktion oder Name, auch nicht als Filter | wie oben | Im Test |
| Werte erst ab fünf abgeschlossenen Abläufen im Zeitraum, sonst «zu wenige Abläufe» | Einzelne Fälle lassen sich sonst erkennen. | Im Test |
| Zeitraum: letzte 12 Monate oder letztes Kalenderjahr, keine freie Wahl | Mit freien Zeiträumen liessen sich einzelne Abläufe herausrechnen. | Im Test |
| Flow rechnet beim Aufruf und speichert nichts; nach 730 Tagen fallen gelöschte Abläufe weg | keine neue Datensammlung | Im Test |
| Kein Export und keine API | keine Weitergabe an andere Auswertungen | Im Test |
| Sicht nur mit dem Recht, Vorlagen zu bearbeiten, und ohne Zuteilung zu einem Schulhaus | Wer nur ein Schulhaus sieht, sähe sonst Werte der ganzen Schule. | Im Test |

Ort: eine Zeile auf der Karte in der Liste (letzte 12 Monate) und der Abschnitt «Kennzahlen» bei der Vorlage, keine eigene
Seite. Übersprungene Schritte zählen nicht als verspätet. Grundlage ist § 9 Abs. 2 IDG (nicht personenbezogener Zweck, keine
Rückschlüsse auf Personen); eine Fachperson bestätigt es noch. Vor dem Echtbetrieb nehmen
Personalvertretung und Datenschutz Stellung.

## 4. Entscheide

E1 bis E24 stammen aus dem Konzept des Prototyps und behalten ihre Nummern.

| Nr. | Frage | Entscheid | Verbindlichkeit | Status |
| --- | --- | --- | --- | --- |
| E1 | Engine oder weitere Vorlagen zuerst? | Engine zuerst | BESCHLOSSEN 24.11.2026 | Erledigt 🟢 |
| E2 | Umfang Stufe 1 | Abschnitte 3.1 bis 3.4 | BESCHLOSSEN 24.11.2026 | Erledigt 🟢 |
| E3 | Grafischer Prozessdesigner | nein, Tabelle mit automatischem Ablaufbild | BESCHLOSSEN 25.12.2026 | Erledigt 🟢 |
| E4 | Eigene Art «Formular» | ja, mit einfachen Feldern (Text, Zahl, Datum, Auswahl) | BESCHLOSSEN 24.12.2026 | 🟢 Erledigt |
| E5 | Wer darf eingreifen? | Prozessverantwortung je Vorlage | BESCHLOSSEN 24.11.2026 | Erledigt 🟢 |
| E6 | Eskalation | unter Einstellungen pflegbar, vorgesetzte Rolle je Funktion | BESCHLOSSEN 24.11.2026 | Erledigt 🟢 |
| E7 | Vorlauf beim Start aus einem Termin | sobald der erste Schritt fällig wird | BESCHLOSSEN 25.12.2026 | 🟢 Erledigt |
| E8 | Version eines Unterprozesses | beim Start des Unterprozesses | BESCHLOSSEN 25.12.2026 | 🟢 Erledigt |
| E9 | Kontext im laufenden Ablauf ändern | ja, mit Begründung, für offene Schritte | BESCHLOSSEN 24.12.2026 | 🟢 Erledigt |
| E10 | Laufende Abläufe auf neue Version umstellen | nein, sie laufen nach ihrer Fassung fertig | BESCHLOSSEN 24.12.2026 | Erledigt 🟢 |
| E11 | Sammelstart für mehrere Personen | ja: ein Ablauf je Eintrag, alle oder keiner (3.2) | BESCHLOSSEN 24.12.2026 | 🟢 Erledigt |
| E12 | Einstufung gesetzlicher Fristen | in der Vorlage, fachlich zu prüfen | ZU PRÜFEN | Offen |
| E13 | Benachrichtigungen (E-Mail, Teams) | Hinweise ohne Namen an Funktionspostfächer in Flow (3.3), ausgeschaltet als Vorgabe; alles Weitere, auch Teams, als EduKSX-weiter Dienst | BESCHLOSSEN 24.12.2026 | 🟢 Erledigt |
| E14 | Kompetenzmerkmale | Eigenschaft der Zuweisung im Funktionendiagramm | BESCHLOSSEN 24.11.2026 | Erledigt 🟢 |
| E15 | Ort des Funktionendiagramms | eigenes Modul `orgchart` (EduKSX-Orgchart; Funktionendiagramm, Organigramm, Stellenbeschreibungen); bis dahin in Flow. Name nach [REGISTER-MODULE](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/REGISTER-MODULE.md), #471 | BESCHLOSSEN 24.11.2026, Name 28.12.2026 | Offen |
| E16 | Aufgabenbereiche | Aufgaben behalten ihre Nummer, gruppiert nach 23 Hauptbereichen; Zuordnung ZU PRÜFEN | BESCHLOSSEN 24.11.2026 | Offen |
| E17 | Zeitpunkte und Intervalle steuern die Zeitregeln | ja; geht mit dem Kalender zu `planner` | BESCHLOSSEN 24.11.2026 | Erledigt 🟢 |
| E18 | Plausibilität des Funktionendiagramms (fehlender Entscheid, fehlende Ausführung, Konflikt, Funktionstrennung) | ja, als Hinweise, die nichts sperren (3.7) | BESCHLOSSEN 24.12.2026 | 🟢 Erledigt |
| E19 | Periode und Intervall | getrennt mit Verknüpfung; geht mit dem Kalender zu `planner` | BESCHLOSSEN 10.12.2026 | Erledigt 🟢 |
| E20 | Wer führt Erlasse und Fassungen? | Codex; Flow speichert Verweis, Stelle und geprüfte Fassung | BESCHLOSSEN 10.12.2026 | Erledigt 🟢 |
| E21 | Wann wird ein Review fällig? | nur wenn der zitierte Paragraf geändert hat; ohne Stellenangabe bei jeder Fassung (ZU PRÜFEN) | BESCHLOSSEN 24.11.2026 | Erledigt 🟢 |
| E22 | Wer erhält den Prüfauftrag? | Prozessverantwortliche der Vorlage | BESCHLOSSEN 10.12.2026 | Erledigt 🟢 |
| E23 | Merkblätter von Behörden | in Codex, Klasse C (Codex-Entscheid 22.11.2026) | BESCHLOSSEN 24.11.2026 | Erledigt 🟢 |
| E24 | Gemeindeeigene Erlasse | über die kommunale Sammlung in Codex | BESCHLOSSEN 10.12.2026 | Erledigt 🟢 |
| E25 | Ort des Jahreskalenders | in `planner`: Termine, Ferien, Zeitregeln und Ansichten. Flow nutzt sie als Auslöser und Frist und zeigt sie an | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| E26 | Schulhäuser | in Flow, bis ein anderes Modul sie führt (welches, ist ZU PRÜFEN: Das Modulregister nennt dafür noch keines); Zuteilung je Konto, Schulhaus je Ablauf | BESCHLOSSEN 24.12.2026 | 🟢 Erledigt |
| E27 | Aufrufprotokoll und Personaldossier | gehört nicht dazu: Es ist ein technischer Nachweis und wird 730 Tage nach Abschluss gelöscht, Akten liegen im Dossier. Vorbehalt: Bestätigung durch eine Fachperson vor dem Echtbetrieb (ZU PRÜFEN) | BESCHLOSSEN 28.12.2026 | Offen |
| E28 | Kennzahlen | nur je Vorlage, nie je Person oder Funktion (3.9) | BESCHLOSSEN 28.12.2026 | Im Test |

## 5. Abgleich mit EduKSX-Architektur

| Stand im Prototyp | Gilt für dieses Konzept | Grundlage | Status |
| --- | --- | --- | --- |
| Eigener Jahreskalender mit Ferien und Zeitregeln in Flow | Kalender in `planner` nach E25; FLW-F-15 bis 19, 22 und 35 sind dorthin verschoben | Kachel 24.12.2026, #112 | Erledigt 🟢 |
| Anbindung «EduKSX-Staffing» | Modul `staffing` hat ein eigenes Repo EduKSX-Staffing und plant Pensen, Einsätze und Stellvertretungen; `planner` macht das nicht | [REGISTER-MODULE](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/REGISTER-MODULE.md), #421 | Erledigt 🟢 |
| Schlüssel und Geräte in EduKSX-Shop | `shop` macht Bestellungen, keine Geräteverwaltung; das zuständige Modul ist offen (Abschnitt 9) | MODULE-UEBERSICHT | Erledigt 🟢 |
| Anmeldung nur über EduKSX-Ident, keine lokalen Konten | Lokales Login ist Standard in jedem Modul, Erwachsene mit Passkey (AN1, AN13); vor dem Echtbetrieb OIDC mit dem Mandanten der Schule (AN12); Ident ist ein weiterer Anbieter | [KONZEPT-ANMELDUNG](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ANMELDUNG.md) | Erledigt 🟢 |
| Personen, Organisation und Schuljahre aus EduKSX-Core | `core` ist nur eine Bibliothek ohne Daten. Personen, Klassen und Schuljahr führt `connect`, Konten und Rollen `ident`. Bis `connect` produktiv ist, darf ein eigenständiges Modul Stammdaten befristet selbst führen, mit `platform_id` | [MODULE-UEBERSICHT](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/MODULE-UEBERSICHT.md), #135 | Erledigt 🟢 |
| PostgreSQL 16, DB-Standard 1.3, API-Standard 1.2 | PHP 8.5, Laravel 13, Inertia/React/TypeScript, Node 26, PostgreSQL 18; DB-Standard 1.5 (1.6 im Test) und API-Standard 1.3 (1.4 im Test). SQL und OpenAPI des Prototyps sind vor der Übernahme daran anzugleichen | [KONZEPT-STACK](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-STACK.md) | Erledigt 🟢 |
| Eigene Oberflächen-Bausteine des Prototyps | Bausteine und Farben aus `@eduksx/ui` (DS32, DS34) | [KONZEPT-DESIGN](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DESIGN.md) | Erledigt 🟢 |

## 6. Anforderungen

### 6.1 Fachlich

| ID | Anforderung | Priorität | Herkunft im Prototyp | Status |
| --- | --- | --- | --- | --- |
| FLW-F-01 | Ablaufvorlagen mit Code, Titel, Gruppe, Stichtagname, Beschreibung und Startfeldern (Text, Zahl, Datum, Auswahl, Person). | MUSS | Ablaufvorlagen | 🟢 Erledigt |
| FLW-F-02 | Schritte mit Titel, verantwortlicher Rolle, Frist relativ zum Stichtag (`T−21`), Vorgängern, Bedingung, zu informierenden Rollen, Nummer im Funktionendiagramm. | MUSS | Vorlage › Schritte | 🟢 Erledigt |
| FLW-F-03 | **Quellenangabe bei jedem Schritt** (Gesetz/Paragraf, Merkblatt, interne Grundlage) mit Quellenverzeichnis je Vorlage. | MUSS (BESCHLOSSEN) | Quellen | 🟢 Erledigt |
| FLW-F-04 | Ein Schritt ruft höchstens einen Vorgang aus dem Vorgangsregister auf; Parameter mit Platzhaltern aus Startfeldern, Datumsrechnung (`{stichtag-14}`) und Ergebnissen früherer Schritte (`{o5.benutzername}`). | MUSS | Vorgänge, Platzhalter | 🟢 Erledigt |
| FLW-F-05 | Vorgangsregister: jedes Modul meldet Vorgänge mit Parametern, Ergebnis und Antwortart (sofort / mit Rückmeldung). | MUSS | Vorgänge der Module | 🟢 Erledigt |
| FLW-F-06 | Prüfung vor Freigabe: Kreise, fehlende Parameter, unbekannte Platzhalter, Ergebnisse noch nicht vorhanden, Frist vor Vorgänger, Rolle gegen Funktionendiagramm (V/I). | MUSS | Vorlage › Prüfung | 🟢 Erledigt |
| FLW-F-07 | Versionierung: Änderungen an freigegebener Vorlage ergeben einen Entwurf mit neuer Version; freigeben durch berechtigte Rolle (SV bereitet vor, RV gibt frei). | MUSS | Versionierung | 🟢 Erledigt |
| FLW-F-08 | Ablaufbild (Bahnen je Rolle, Reihenfolge) zu jeder Vorlage. | SOLL | Ablaufbild | 🟢 Erledigt |
| FLW-F-09 | Ablauf starten mit Kontext und Stichtag; Vorschau mit Fristen und entfallenden Schritten; Ablauf arbeitet mit Kopie der Vorlage. | MUSS | Ablauf starten | 🟢 Erledigt |
| FLW-F-10 | Motor: Schritt wird «bereit», wenn Vorgänger erledigt sind; automatische Schritte laufen bei erreichter Frist; Rückmeldungen schliessen Schritte ab; Fehler mit «Erneut versuchen». | MUSS | Laufende Abläufe | 🟢 Erledigt |
| FLW-F-11 | Meine Aufgaben je Rolle/Person mit Frist und Überfälligkeit; Schritte erledigen, überspringen (mit Begründung), Frist/Zuständigkeit ändern. | MUSS | Meine Aufgaben | 🟢 Erledigt |
| FLW-F-12 | Hinweise an informierte Rollen (Start, Abschluss, Fehler). | SOLL | Hinweise | 🟢 Erledigt |
| FLW-F-13 | Aufrufprotokoll mit aufgelösten Parametern, Antwort, Status, Auslöser – nachvollziehbar und unveränderbar. | MUSS | Aufrufprotokoll | 🟢 Erledigt |
| FLW-F-14 | Funktionendiagramm pflegen (Nummer, Aufgabe, Kompetenz je Rolle); Vorschläge und Warnungen in der Vorlage. | SOLL | Funktionendiagramm | 🟢 Erledigt |
| FLW-F-20 | Termin aus `planner` mit einer Ablaufvorlage verknüpfen; «Ablauf starten» übernimmt das Datum des Termins als Stichtag. | MUSS | Verknüpfung | 🟢 Erledigt |
| FLW-F-21 | Abläufe automatisch starten durch Ereignisse anderer Module (Datensatz erstellt/geändert, Status geändert, z. B. «Anstellung genehmigt» → Onboarding), durch Termine aus `planner` (Start, sobald der erste Schritt fällig wird) und durch den Abschluss eines anderen Ablaufs; doppelte Starts werden protokolliert statt ausgeführt. | MUSS | Auslöser | 🟢 Erledigt |
| FLW-F-23 | 45 Ablaufvorlagen des Prototyps als Startpaket (nach Prüfung der Quellen «ZU PRÜFEN»). | SOLL | Vorlagen | 🟢 Erledigt |
| FLW-F-24 | Arten von Schritten: Aufgabe, Aufruf an Modul, Genehmigung (Ablehnung mit Begründung), Entscheidung (Möglichkeiten), Nachweis, Termin, Formular, Warten bis Frist, Benachrichtigung, Unterprozess. | MUSS | Vorlage › Schritt (Art) | 🟢 Erledigt |
| FLW-F-25 | Verzweigung: Bedingung auf das Ergebnis eines früheren Schritts; entfällt ein Zweig, entfallen die Schritte, die nur auf ihn warten. Prüfung: der entscheidende Schritt muss Vorgänger sein. | MUSS | Zweige | 🟢 Erledigt |
| FLW-F-26 | Unterprozess startet eine freigegebene Vorlage mit übernommenen Startwerten und schliesst den Schritt bei deren Abschluss ab; Kreise werden bei der Prüfung erkannt. | MUSS | Unterprozess | 🟢 Erledigt |
| FLW-F-27 | Fristarten gesetzlich (Quelle mit Paragraf Pflicht), intern, Empfehlung; Eskalationsstufen je Fristart (Erinnerung, überfällig, vorgesetzte Stelle, Leitung); blockierte Schritte mit abgelaufener Frist als «Frist gefährdet». | MUSS | Fristen, Eskalation | 🟢 Erledigt |
| FLW-F-28 | Eingriffe durch Prozessverantwortliche mit Begründung: pausieren/fortsetzen, abbrechen (Unterprozesse mit, Kompensationshinweis für ausgeführte Aufrufe), Stichtag verschieben, Angaben berichtigen, Schritt überspringen, wieder öffnen (ohne automatische Wiederholung), Zuständigkeit ändern, Schritt einfügen. | MUSS | Eingriffe | 🟢 Erledigt |
| FLW-F-29 | Journal je Ablauf (Start, Entscheide, Unterprozesse, Eskalationen ab Stufe 3, Eingriffe) getrennt vom Aufrufprotokoll. | MUSS | Journal | 🟢 Erledigt |
| FLW-F-32 | Stellvertretung während Abwesenheiten (Aufgaben, Hinweise, Eskalationen an die Vertretung) und Delegation einzelner Schritte (Verantwortung bleibt; Merkmal «nicht delegierbar» beachtet). | MUSS | Stellvertretungen, Delegieren | 🟢 Erledigt |
| FLW-F-33 | Vier-Augen-Prinzip: nach einer Genehmigung zweite Prüfung durch eine andere Funktion; Mehrfachgenehmigung mit Quorum (alle, Mehrheit, mindestens n). | MUSS | Genehmigung | 🟢 Erledigt |
| FLW-F-34 | Rollenbasierte Übersicht (Entscheide, Eskalationen, gesetzliche Fristen, Fehler, Belastung je Funktion). | SOLL | Übersicht | 🟢 Erledigt |
| FLW-F-36 | Prozesslenkung: Prozessblatt (Nummer, Kategorie, Schutzbedarf, Reviewintervall, Gültigkeit, Dokumente), Freigabe mit Änderungsbegründung, Versionsverlauf, Prozessreviews, Prozesslandkarte. | SOLL | Stufe 3 | 🟢 Erledigt |
| FLW-F-37 | Rechtsgrundlagen: Rückwärtssuche, Schritte ohne geprüfte Grundlage, Änderung einer Rechtsgrundlage (im Betrieb aus EduKSX-Codex) löst Reviews aus. | SOLL | Rechtsgrundlagen | 🟢 Erledigt |
| FLW-F-38 | Vorlagenbibliothek mit Versionsvergleich und Drei-Wege-Abgleich; lokale Anpassungen werden nie überschrieben, laufende Abläufe nie verändert. | SOLL | Bibliothek | 🟢 Erledigt |
| FLW-F-39 | Quellenverweis je Schritt strukturiert: Erlass bzw. Merkblatt aus EduKSX-Codex, Stelle (§), geprüfte Fassung; Freitext nur für schuleigene Unterlagen (E23, E24). | SOLL | Rechtsgrundlagen › EduKSX-Codex | 🟢 Erledigt |
| FLW-F-40 | Abgleich mit EduKSX-Codex: neue Fassung eines verwendeten Erlasses macht den Review der betroffenen Vorlagen fällig (nicht doppelt); Prüfauftrag an die Prozessverantwortlichen. | SOLL | Abgleich mit EduKSX-Codex | 🟢 Erledigt |
| FLW-F-31 | Einstellungen: Kataloge Kompetenzen, Funktionen (gruppiert), Aufgabenbereiche und Eskalation mit Kürzel, Bezeichnung, Beschreibung, Tooltip, Farbe, Aktiv; verwendete Einträge nur deaktivieren. Funktionendiagramm später in EduKSX-Orgchart (E15). | SOLL | Einstellungen | 🟢 Erledigt |
| FLW-F-30 | Auslöseprotokoll mit Quelle, Vorlage, Ergebnis (gestartet, doppelt, ohne Ablauf). | SOLL | Auslöser | 🟢 Erledigt |
| FLW-F-43 | Hinweise an Funktionspostfächer: höchstens eine E-Mail je Werktag und Funktion, nur Anzahl und Link; Vorgabe ausgeschaltet. | SOLL | Funktionen, Einstellungen | 🟢 Erledigt |
| FLW-F-42 | Schulhäuser: Katalog, Zuteilung der Konten, Schulhaus je Ablauf; zugeteilte Konten sehen und bearbeiten nur Abläufe ihrer Schulhäuser und der ganzen Schule. | SOLL | Schulhäuser | 🟢 Erledigt |
| FLW-F-44 | Sammelstart: eine Vorlage für bis zu 30 Einträge starten, ein Ablauf je Eintrag, alle oder keiner. | SOLL | Ablauf starten (E11) | 🟢 Erledigt |
| FLW-F-45 | Funktionendiagramm: Hinweise bei fehlendem Entscheid, fehlender Ausführung, Konflikt und Funktionstrennung, mit Filter. | SOLL | Funktionendiagramm (E18) | 🟢 Erledigt |
| FLW-F-41 | Fristen offener Schritte an `planner` liefern, damit sie im Kalender erscheinen (nur für berechtigte Rollen). | SOLL | Kalender (E25) | 🟢 Erledigt |

### 6.2 Nicht fachlich

| ID | Anforderung | Priorität | Status |
| --- | --- | --- | --- |
| FLW-NF-01 | Motor läuft serverseitig als geplanter Job (mind. alle 15 Min. und bei jedem Ereignis); idempotent, kein Schritt wird doppelt ausgelöst. | MUSS | Im Test |
| FLW-NF-02 | Aufrufe an Module mit Zeitlimit, Wiederholung mit Backoff, Idempotenzschlüssel (Aufruf-ID); Modul-Ausfall blockiert nur betroffene Schritte. | MUSS | Im Test |
| FLW-NF-03 | Aufrufprotokoll nur anhängend (append-only), Aufbewahrung gemäss Aktenführung (ab 1.1.2029 digital, ZU PRÜFEN). | MUSS | Im Test |
| FLW-NF-05 | Zeitzone Europe/Zurich; Arbeitstage, Feiertage und Ferien kommen aus `planner`. | MUSS | In Arbeit |
| FLW-NF-06 | Rollen aus EduKSX-Ident; Aufgaben nur für eigene Rollen sichtbar, Übersicht für Schulverwaltung/Schulleitung. | MUSS | Im Test |

## 7. Umsetzung

- **Drei Teile:** Vorlagen und Register, Motor (Warteschlange und Zeitplan), Oberfläche.
- **Motor:** läuft mindestens alle 15 Minuten und bei jedem Ereignis; kein Schritt wird doppelt ausgelöst.
- **Aufrufe** mit Kennung, Zeitlimit und Wiederholung; dauerhaft fehlgeschlagene Aufrufe werden abgelegt. Fällt ein Modul aus,
  warten nur seine Schritte.
- **Drei Protokolle getrennt:** Journal (fachlich), Aufrufprotokoll (technisch), Audit (Sicherheit).

### Zustände eines Schritts

```
wartet ──(Vorgänger erledigt/übersprungen, Bedingung erfüllt)──► bereit ──(automatisch & Frist erreicht)──► laeuft
   │                                                             │ manuell erledigen                       │
   └─(Bedingung nicht erfüllt)─► uebersprungen                    ▼                                         ▼
                                                               erledigt ◄──(Rückmeldung ok)── laeuft ──(Fehler)──► fehler ─(wiederholen)─► laeuft
```

`geplant` = bereit, aber Frist noch nicht erreicht (automatische Aufrufe, Warten, Benachrichtigung). Ein Ablauf ist
abgeschlossen, wenn alle Schritte erledigt oder übersprungen sind.

Ergänzungen Stufe 1 (Referenz: `motor()` in `prototypen/ablaufplanung/assets/app.js`):

- Bedingung auf ein Kontextfeld → sofort `uebersprungen` (Nachfolger laufen weiter). Bedingung auf ein Ergebnis →
  `wartet`, bis der entscheidende Schritt erledigt ist; trifft sie nicht zu → `uebersprungen` mit `is_branch_skipped`;
  ein Schritt, dessen Vorgänger **alle** so übersprungen sind, entfällt ebenfalls.
- Unterprozess: beim Bereitwerden Kind-Ablauf starten → `laeuft`; Kind abgeschlossen → `erledigt`, Kind abgebrochen →
  `fehler`. Warten: bei erreichter Frist `erledigt`. Benachrichtigung: bei erreichter Frist Hinweis an Rolle und
  Informierte, `erledigt`.
- Ablauf `paused`: Motor und Eskalation ruhen. Ablauf `cancelled`: offene Schritte `cancelled`.
- Nach «wieder öffnen» gilt `is_manual_only`: ein automatischer Aufruf läuft nicht ein zweites Mal von selbst.

### Daten

Schema `flow`: `roles`, `responsibility_tasks`, `responsibility_task_roles`, `sources`, `source_changes`, `modules`,
`module_operations`, `module_events`, `templates`, `template_fields`, `template_steps`, `template_step_predecessors`,
`template_step_informed_roles`, `template_process_owners`, `template_versions`, `template_reviews`, `template_triggers`,
`escalation_rules`, `runs`, `run_steps`, `operation_calls`, `notices`, `run_journal_entries`, `trigger_events`, `substitutions`.
Die Tabellen `calendar_*`, `role_calendar_roles` und `school_holidays` aus dem SQL des Prototyps gehören nach E25 zu `planner`.

### API

`/api/v1/me/tasks`, `/api/v1/org/overview`, Vorlagen (`…/release`, `…/copy`, `…/diagram`), Abläufe (`/runs`, `/runs/preview`,
`…/pause`, `…/resume`, `…/reference-date`), Schritte (`…/completion`, `…/skip`, `…/retry`, `…/reopen`), Register (`/modules`),
Ereignisse (`/module-events`, `/source-changes`, `/trigger-events`), Rückmeldungen (`/operation-calls/callback`). Ereignisse:
`flow.operation.invoked`, `flow.run.completed`, `flow.step.escalated`, `flow.template.review_due`.

### Rechte

| Recht (Scopes) | Schulverwaltung | Schulleitung | Ressortvorstand | Mitarbeitende | Module (technisch) |
|---|---|---|---|---|---|
| Lesen – `flow:*.read` | ✓ | ✓ | ✓ | eigene Aufgaben | – |
| Bearbeiten – `flow:runs.write`, `flow:notices.write` | ✓ | ✓ | ✓ | eigene Aufgaben | – |
| Vorlagen – `flow:templates.write`, freigeben `flow:templates.admin` | bearbeiten (V) | bearbeiten | freigeben (E) | – | – |
| Register – `flow:modules.write`, `flow:operation-calls.write` | – | – | – | – | ✓ (Client-Credentials) |
| Verwaltung – `flow:{roles,responsibility-tasks,sources}.write`, `flow:modules.admin` | ✓ | – | – | – | – |

### Schnittstellen

| Partner | Richtung | Inhalt |
| --- | --- | --- |
| alle Module | ↔ | Vorgänge im Register melden, Aufrufe empfangen, Rückmeldungen senden |
| `planner` | ↔ | Termine, Ferien und Schultage als Auslöser und Frist; Fristen offener Schritte zurück |
| `staffing` | ← | «Anstellung genehmigt», «Austritt erfasst», «Pensum geändert» starten Abläufe |
| `ident`, `connect` | ↔ | Konten, Zugänge und Sperren auslösen; Personen und Rollen lesen |
| `sign` | ↔ | Unterschrift einholen und auf das Ergebnis warten |
| `codex` | ← | Erlasse, Fassungen und Unterschiede je Paragraf |
| `portal` | ← | eingegangenes Formular startet einen Ablauf; `portal` zeigt nur den Stand |

## 8. Prüfpunkte vor dem Echtbetrieb

| Nr. | Prüfpunkt | Bereich | Status |
| --- | --- | --- | --- |
| FLW-P-01 | Alle Quellen mit «ZU PRÜFEN» (44 Schritte im Prototyp 0.17.5) fachlich geklärt; jede freigegebene Vorlage hat bei jedem Schritt eine gültige Quelle. | Fachlich | In Arbeit |
| FLW-P-02 | Vorlagen der Personalabläufe mit Schulverwaltung und Ressortvorstand abgenommen (Funktionendiagramm der Gemeinde). | Fachlich | Offen |
| FLW-P-03 | Fristen aus Terminen von `planner` mit Referenztests geprüft (Ferien, Arbeitstage, Jahreswechsel). | Tests | Offen |
| FLW-P-04 | Motor: Doppelauslösung ausgeschlossen (paralleler Worker, Neustart), Fehler und Wiederholung getestet, Modul-Ausfall simuliert. | Tests | Im Test |
| FLW-P-05 | Jedes angebundene Modul hat seine Vorgänge im Register gemeldet; Vertragstests (Parameter/Ergebnis) je Vorgang grün. | Schnittstellen | Offen |
| FLW-P-06 | Aufrufprotokoll enthält keine unnötigen Personendaten (nur Verweise und benötigte Parameter); Aufbewahrungsfrist festgelegt. | Datenschutz | Im Test |
| FLW-P-07 | Offene Fragen der Prozessliste entschieden (Zeitpunkt Login, Sperrregeln Offboarding, Modul für Schlüssel/Geräte). | Fachlich | Offen |
| FLW-P-09 | Pilot: ein Eintritt und ein Austritt einer Lehrperson vollständig über Flow mit echten Modulaufrufen. | Abnahme | Offen |
| FLW-P-10 | Stufe 1: Zweige, Unterprozess (inkl. Abbruch), Pause, Stichtag verschieben, Wiederöffnen ohne Doppelaufruf, doppelter Auslöser mit den Szenarien des Prototyps getestet. | Tests | Im Test |
| FLW-P-11 | Einstufung gesetzlicher Fristen und Eskalationsstufen fachlich abgenommen (Konzept E6, E12). | Fachlich | Offen |

Gemeinsame Prüfpunkte aller Module:

| Nr. | Prüfpunkt | Bereich | Status |
| --- | --- | --- | --- |
| G-01 | Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nach IDG Kanton Zürich geprüft; Verzeichnis der Bearbeitungstätigkeiten nachgeführt. | Datenschutz | Offen |
| G-02 | ISDS-Konzept (Schutzbedarf, Massnahmen) erstellt; Personendaten nur so viele wie nötig (Datenminimierung). | Datenschutz | Offen |
| G-03 | Datenhaltung und Sicherungen in der Schweiz; Auftragsbearbeitungsvertrag mit dem Betreiber. | Datenschutz | Offen |
| G-04 | Aufbewahrungs- und Löschfristen je Tabelle festgelegt (Archivgesetz, Personalrecht), Löschung bzw. Anonymisierung automatisiert. | Datenschutz | Im Test |
| G-05 | Anmeldung nach KONZEPT-ANMELDUNG umgesetzt: Passkey für Erwachsene (AN13), vor dem Echtbetrieb OIDC mit dem Mandanten der Schule (AN12), Ident als weiterer Anbieter; zwei Notfallkonten. | Sicherheit | In Arbeit |
| G-06 | Mandantentrennung technisch durchgesetzt (Row-Level-Security o. ä.) und mit Tests über zwei Mandanten belegt. | Sicherheit | Im Test |
| G-07 | Rechte-Matrix umgesetzt und je Rolle automatisiert getestet (positiv und negativ). | Sicherheit | Im Test |
| G-08 | Änderungsprotokoll (wer, wann, alt/neu) für alle fachlichen Tabellen; Protokolle manipulationssicher und mit Frist. | Sicherheit | Im Test |
| G-09 | Sicherheitsprüfung (OWASP ASVS Stufe 2, Penetrationstest) ohne offene hohe Befunde; CodeQL und Abhängigkeitsprüfung grün. | Sicherheit | Offen |
| G-10 | OpenAPI-Beschreibung vollständig, Konformitätstests gegen die laufende API grün (Fehlerformat, ETag/If-Match, Seiten). | Schnittstellen | Im Test |
| G-11 | Ereignisse an andere Module beschrieben, mit Wiederholung bei Ausfall und Idempotenz. | Schnittstellen | Im Test |
| G-12 | Barrierefreiheit WCAG 2.1 AA geprüft (Tastatur, Screenreader, Kontrast, Status nicht nur über Farbe). | Bedienung | In Arbeit |
| G-13 | Auftritt nach CI MarKusSXCH; keine Fremd-/Herstellernamen; Begriffe über EduKSX-Glossary. | Bedienung | Offen |
| G-14 | Sicherung und Wiederherstellung getestet; RTO/RPO dokumentiert und eingehalten. | Betrieb | Im Test |
| G-15 | Überwachung (Verfügbarkeit, Fehler, Laufzeiten) ohne Personendaten in Protokollen; Betriebshandbuch vorhanden. | Betrieb | Im Test |
| G-16 | Datenübernahme aus Prototyp bzw. Altsystem getestet; Testdaten des Prototyps nicht in der Produktion. | Betrieb | In Arbeit |
| G-17 | Abnahme durch Projektverantwortliche:r mit Pilotschule; Schulung und Hilfetexte bereit. | Abnahme | Offen |

### Nachweise

«Im Test» heisst: Es gibt einen automatischen Nachweis, die Abnahme durch Projektverantwortliche:r steht aus.

| Nr. | Nachweis | Was noch fehlt | Status |
| --- | --- | --- | --- |
| FLW-P-04 | `EngineReliabilityTest`: zwei Läufe gleichzeitig, Abbruch mitten im Lauf, Modul-Ausfall mit Wiederholung, ein fehlerhafter Ablauf hält die anderen nicht auf | – | Im Test |
| FLW-P-06 | `EngineReliabilityTest`: ein Aufruf enthält nur die Angaben, die der Vorgang im Register nennt. Frist: mit dem Ablauf, 730 Tage nach Abschluss | Frage zum Personaldossier (Abschnitt 9) | Im Test |
| FLW-P-10 | `EngineTest`, `EngineReliabilityTest`: Zweige, Unterprozess mit Abbruch, Pause, Stichtag, Wiederöffnen, doppelter Auslöser | – | Im Test |
| G-04 | [DATENMODELL](DATENMODELL.md) nennt die Frist jeder Tabelle, `ApiTest` vergleicht mit der Datenbank; `flow:aufraeumen` täglich | Fristen durch Fachperson bestätigen (#3) | Im Test |
| G-05 | Passkey zum Anmelden, als zweiter Faktor und zum Bestätigen: `PasskeyTest` | Passkey als Pflicht mit Frist, OIDC, Ident, Notfallkonten | In Arbeit |
| G-06 | Filter im Modell statt Regeln in der Datenbank; `OrganizationScopeTest` prüft jede Tabelle mit zwei Organisationen | – | Im Test |
| G-07 | `AccessMatrixTest`: jede Route mit jeder Rolle, erlaubt und verboten | – | Im Test |
| G-08 | `OrganizationScopeTest`: Änderungen an Fachtabellen stehen im Protokoll; das Sicherheitsprotokoll ist verkettet (EduKSX-Core) | – | Im Test |
| G-10 | `OpenApiTest`: jede Route ist beschrieben, Antworten entsprechen der Beschreibung; `ConformanceTest` prüft die gemeinsamen Regeln | – | Im Test |
| G-11 | Seite «Entwickler» beschreibt die Ereignisse; Postausgang mit Wiederholung, Kennung gegen doppelte Verarbeitung | Empfang durch ein echtes Modul | Im Test |
| G-12 | Prüfung mit axe auf allen Seiten hell und dunkel, in der CI | Durchgang mit Tastatur und Screenreader durch eine Person | In Arbeit |
| G-14 | `OperationTest` spielt eine Sicherung zurück; Zeiten und Ablauf in [BETRIEB](BETRIEB.md) | Sicherung ausserhalb des Servers, PostgreSQL | Im Test |
| G-15 | `/up`, `/health` und Protokolle ohne Angaben zu Personen (`OperationTest`); Handbuch [BETRIEB](BETRIEB.md) | Anschluss an die Überwachung des Betriebs | Im Test |
| G-16 | `OperationTest`: in Produktion keine Beispieldaten und keine Simulation | Datenübernahme, falls es ein Altsystem gibt | In Arbeit |

## 9. Offene Punkte

| Punkt | Verbindlichkeit | Status |
| --- | --- | --- |
| Fachliche Prüfung der 44 Schritte: Quellen und Fristen sind einzeln entschieden ([Prüfliste](PRUEFUNG-QUELLEN.md)). Offen bleiben die Gemeinderegel zu den Offerten und die Bestätigung durch eine Fachperson | BESCHLOSSEN 28.12.2026 | In Arbeit |
| Ab wann dürfen Logins erstellt werden? 21 Tage vor dem Eintritt anlegen, gültig ab 14 Tage davor (wie die Vorlage) | BESCHLOSSEN 24.12.2026 | Erledigt 🟢 |
| Wann wird beim Austritt was gesperrt? Login und Zugänge am Tag nach dem letzten Arbeitstag (wie die Vorlage) | BESCHLOSSEN 24.12.2026 | Erledigt 🟢 |
| Welches Modul führt Schlüssel und Geräte? EduKSX-Shop, wie in den Vorlagen | BESCHLOSSEN 24.12.2026 | Erledigt 🟢 |
| Vikariate und Schulsozialarbeit als eigene Vorlagen? Vikariate bestehen (kantonal, kommunal). Schulsozialarbeit nur als Funktion beim Ein- und Austritt von Personal, keine Fälle von Lernenden | BESCHLOSSEN 24.12.2026 | 🟢 Erledigt |
| Teilaufgaben eines Termins als eigene Ablaufschritte führen? Nein, sie bleiben in EduKSX-Planner; braucht es Zuständigkeit und Fristen, startet der Termin eine Vorlage | BESCHLOSSEN 24.12.2026 | Erledigt 🟢 |
| Gehört das Aufrufprotokoll zum Personaldossier (digitale Aktenführung ab 2029)? Nein, unter Vorbehalt (E27); eine Fachperson bestätigt es vor dem Echtbetrieb | BESCHLOSSEN 28.12.2026 | Offen |
| Braucht Flow Organisationseinheiten? Ja, Schulhäuser (3.7, E26) | BESCHLOSSEN 24.12.2026 | 🟢 Erledigt |
| Funktionspostfächer für Mitteilungen per E-Mail? Ja, ausgeschaltet vorbereiten (3.3, E13) | BESCHLOSSEN 24.12.2026 | 🟢 Erledigt |
| Kennzahlen (Stufe 4)? Nur je Vorlage, ohne Personen (E28, 3.9); vor dem Echtbetrieb mit Personalvertretung und Datenschutz | BESCHLOSSEN 28.12.2026 | Im Test |

## 10. Quellen

| Was | Wo |
| --- | --- |
| Klickbarer Prototyp | <https://markuskeller8200.github.io/EduKSX-Prototyp/ablaufplanung/> |
| Code und README des Prototyps | [`prototypen/ablaufplanung`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/tree/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/ablaufplanung) |
| Pflichtenheft (Ausgangslage dieses Konzepts) | [`docs/umsetzung/flow/PFLICHTENHEFT.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/flow/PFLICHTENHEFT.md) |
| Datenbankstruktur (SQL) | [`docs/umsetzung/flow/datenbank.sql`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/flow/datenbank.sql) |
| API-Beschreibung (OpenAPI) | [`docs/umsetzung/flow/openapi.yaml`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/flow/openapi.yaml) |
| Bisheriges Konzept im Prototyp (E1 bis E24) | [`docs/KONZEPT-FLOW.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/KONZEPT-FLOW.md) |
| Prüfliste | [`prototypen/ablaufplanung/PRUEFLISTE.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/ablaufplanung/PRUEFLISTE.md) |
| Konventionen Datenbank und API | [`docs/umsetzung/README.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/README.md) |

Die Links zeigen auf den Stand 68d93d2 vom 17.12.2026. SQL und OpenAPI sind bewusst nur verlinkt, damit es keine zweite Fassung
gibt; sie kommen erst mit dem Grundgerüst als Migrationen und `openapi/flow-v1.json` in dieses Repository. Dazu ausgewertet:
die Chats des Projekts «EduKSX-Prototyp» bis 15.12.2026.

## 11. Verlauf

- 2026-12-28: Kennzahlen je Vorlage per Kachel freigegeben und umgesetzt (3.9, #54, Im Test).
- 2026-12-28: Abgleich mit dem Modulregister (#45): `staffing` in EduKSX-Staffing, Abgrenzung zu `planner` in Abschnitt 1,
  Funktionendiagramm später in EduKSX-Orgchart (E15).
- 2026-12-28: Quellen und Fristen der 44 Schritte per Kachel entschieden (FLW-P-01, [Prüfliste](PRUEFUNG-QUELLEN.md)). Unveränderte
  Vorlagen erhalten eine neue Version, angepasste die Aktualisierung über die Bibliothek (3.6).
- 2026-12-28: Aufrufprotokoll (E27) und Kennzahlen (E28) per Kachel entschieden; Entwurf zu Kennzahlen in 3.9.
- 2026-12-25: E3, E7 und E8 per Kachel beschlossen, wie sie umgesetzt sind.
- 2026-12-24: Sammelstart (E11) und Auffälligkeiten im Funktionendiagramm (E18) per Kachel beschlossen und umgesetzt (Im Test).
- 2026-12-24: Fünf Fragen aus Abschnitt 9 per Kachel entschieden; «Schulsozialarbeit» als Funktion umgesetzt (Im Test).
- 2026-12-24: Hinweise an Funktionspostfächer per Kachel beschlossen und umgesetzt (3.3, E13, Im Test).
- 2026-12-24: Schulhäuser per Kachel beschlossen und umgesetzt (3.7, E26, Im Test).
- 2026-12-24: E4, E9 und E10 per Kachel entschieden; Schrittart «Formular» und «Angaben berichtigen» umgesetzt (Im Test).
- 2026-12-24: Anmeldung mit Passkey umgesetzt (AN13, noch ohne Pflicht), Nachweise zu den Prüfpunkten in Abschnitt 8. Dabei
  behoben: Schreibsperre bei gleichzeitigen Läufen, ein fehlerhafter Ablauf hielt alle auf, Konten liessen sich nicht löschen,
  keine tägliche Sicherung.
- 2026-12-24: Umsetzung der Anforderungen in Abschnitt 6 im Test (Version 0.1.0). Offen bleibt FLW-NF-05: Flow rechnet in
  Kalendertagen, bis EduKSX-Planner Schultage liefert. Abweichungen beim Datenmodell: [DATENMODELL](DATENMODELL.md).
- 2026-12-24: Konzeptentwurf aus Prototyp 0.17.5, Konzept des Prototyps, Pflichtenheft und Chats zusammengeführt; E25 per Kachel
  entschieden, Kalender nach `planner` verschoben.
