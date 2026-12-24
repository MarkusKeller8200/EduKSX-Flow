# Übergabe an einen neuen Chat – EduKSX-Flow

Stand: **2026-12-24** – Version 0.1.0 ist umgesetzt und im Test, noch kein Release.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.
Kopien im Claude-Projekt: `claude/uebergabe.md` und `claude/projektstand.md` – bei jeder Übergabe beide Orte nachführen.

## Start nächster Chat (Übergabe 2026-12-24)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → KONZEPT-FLOW.md.

**Stand Code und CI**

- Das Modul kommt mit dem Pull Request vom Zweig `claude/project-thread-33tv1w` nach `main`.
- Noch kein Release. Das nächste nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check` (unter einer Minute). PostgreSQL, Image und Barrierefreiheit prüft `ci.yml`.

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt |
| --- | --- | --- | --- |
| #5 bis #22 | 0.1.0 bis 0.5.0 | `_2 in Arbeit`, nach dem Merge `_3 Beta-Test` | Funktionen des Moduls, Testliste je Issue |
| #3 | 0.1.0 – Grundgerüst | `triage` | Datenschutz-Folgenabschätzung prüfen lassen |
| #4 | – | `triage` | Einstellungen des Repositorys, braucht `BLUEPRINT_ADMIN_TOKEN` |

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

### Sitzung 2026-12-24 – Modul umgesetzt

- Blueprint 0.17.0-beta.1 angewendet, Meilensteine und Issues angelegt, Modul aus dem Prototyp umgesetzt (#5 bis #22).
- Offen: siehe [PROJEKTSTAND.md](PROJEKTSTAND.md).

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- Entscheid 2026-12-23: Steckbrief bestätigt, Blueprint auf `main` angewendet.
- Entscheid 2026-12-24: Der Jahreskalender gehört zu EduKSX-Planner, nicht in Flow (E25).
