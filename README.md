# EduKSX-Flow

Wiederkehrende Abläufe einer Schule planen und führen: wer macht was bis wann, gestützt auf welche Grundlage. Jeder Schritt kann
einen Vorgang in einem anderen Modul der EduKSX-Plattform aufrufen. Für Schulverwaltung, Schulleitung und Behörden im Kanton
Zürich.

**Stand:** Version 0.1.0 in Entwicklung, nur mit erfundenen Daten. Noch nicht für den Echtbetrieb freigegeben.

![Seite «Meine Aufgaben»](public/hilfe-bilder/aufgaben.png)

## Was Flow kann

- 45 Ablaufvorlagen als Startpaket, von Onboarding bis Budget, mit Quelle bei jedem Schritt
- Abläufe starten mit Vorschau der Fristen; Aufgaben, Genehmigungen, Entscheidungen, Unterprozesse, Vier-Augen-Prinzip
- Eskalation nach Fristart, Stellvertretung und Delegation
- Eingriffe mit Begründung: pausieren, Stichtag verschieben, überspringen, einfügen, abbrechen
- Vorlagen bearbeiten mit Prüfung, Freigabe, Versionsvergleich und Abgleich mit der Bibliothek
- automatischer Start durch Ereignisse, Termine und abgeschlossene Abläufe
- API mit OpenAPI-Beschreibung unter `/api/docs`

## Starten

Mit Docker unter Windows `scripts\flow-aktualisieren.cmd` doppelklicken. Alles Weitere steht in [BETRIEB](docs/BETRIEB.md).

Für die Entwicklung mit PHP 8.5, Composer und Node 26:

```
composer setup
php artisan flow:grundbestand
php artisan flow:demo
php artisan flow:konto-anlegen anna.muster@schule.example --rolle=admin --funktionen=SV,SL,ICT
composer dev
```

Prüfen vor jedem Commit: `composer ci:check`

## Dokumentation

| Dokument | Inhalt |
| --- | --- |
| [KONZEPT-FLOW](docs/KONZEPT-FLOW.md) | massgebendes Konzept mit Anforderungen und Entscheiden |
| [PROJEKTSTAND](docs/PROJEKTSTAND.md) | was umgesetzt ist und was fehlt |
| [BETRIEB](docs/BETRIEB.md) | Docker, Einstellungen, Sicherung |
| [DATENMODELL](docs/DATENMODELL.md) | Tabellen, Datenklassen, Löschfristen |
| [ROLLEN-RECHTE](docs/ROLLEN-RECHTE.md) | Rechte je Rolle |
| [DATENSCHUTZ](docs/DATENSCHUTZ.md) | Grundlagen, Verzeichnis, Folgenabschätzung |

Plattformweite Vorgaben: [EduKSX-Architektur](https://github.com/MarkusKeller8200/EduKSX-Architektur). Vorlage der Oberfläche:
[EduKSX-Prototyp](https://github.com/MarkusKeller8200/EduKSX-Prototyp).

## Lizenz

[AGPL-3.0-or-later](LICENSE). Fremde Bestandteile: [LIZENZEN](docs/LIZENZEN.md).
