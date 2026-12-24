# Rollen und Rechte – flow

> Erzeugt mit `php artisan eduksx:rollen-rechte` aus `config/eduksx.php` (`access`) – nicht von Hand ändern.
> Regeln: EduKSX-Architektur KONZEPT-ROLLEN (RO1–RO3). Geprüft wird immer das Recht, nie der Rollenname.

| Recht | Bezeichnung | Scope | Schutzklasse | `reader` | `editor` | `admin` | Super-Admin |
| --- | --- | --- | --- | :---: | :---: | :---: | :---: |
| `administration.access` | Administration öffnen | `flow:administration.admin` | privileged |  |  | ✓ | ✓ |
| `catalogs.write` | Funktionendiagramm, Stammdaten und Stellvertretungen bearbeiten (nach Funktion) | `flow:catalogs.write` | normal |  | ✓ | ✓ | ✓ |
| `deadlines.read` | Fristen offener Schritte ohne Namen lesen (EduKSX-Planner) | `flow:deadlines.read` | normal | ✓ | ✓ | ✓ | ✓ |
| `logs.read` | Aufrufprotokoll und Auslöser lesen (nur Abläufe der eigenen Funktion) | `flow:logs.read` | normal | ✓ | ✓ | ✓ | ✓ |
| `modules.write` | Vorgänge und Ereignisse eines Moduls im Register melden | `flow:modules.write` | normal |  |  | ✓ | ✓ |
| `operation_calls.write` | Aufrufe an das eigene Modul abholen und beantworten | `flow:operation_calls.write` | normal |  |  | ✓ | ✓ |
| `persons.read_sensitive` | Auskunft: Abläufe zu einer Person zusammenstellen | `flow:persons.read` | privileged, besonders schützenswert |  |  | ✓ | – |
| `runs.read` | Abläufe und Aufgaben der eigenen Funktion lesen | `flow:runs.read` | normal | ✓ | ✓ | ✓ | ✓ |
| `runs.write` | Abläufe starten und Schritte erledigen | `flow:runs.write` | normal |  | ✓ | ✓ | ✓ |
| `settings.write` | Einstellungen ändern | `flow:settings.admin` | privileged |  |  | ✓ | ✓ |
| `templates.read` | Ablaufvorlagen, Funktionendiagramm und Rechtsgrundlagen lesen | `flow:templates.read` | normal | ✓ | ✓ | ✓ | ✓ |
| `templates.write` | Ablaufvorlagen entwerfen, prüfen und freigeben (nach Funktion) | `flow:templates.write` | normal |  | ✓ | ✓ | ✓ |
| `users.manage` | Konten, Rollen und Funktionen verwalten | `flow:users.admin` | privileged |  |  | ✓ | ✓ |

Schutzklassen: `normal`; `privileged` verlangt den zweiten Faktor; `system` nur Super-Admin.
Super-Admin: alle Rechte ausser besonders schützenswerten (–); dafür braucht auch er eine Rolle (RO3) oder den
protokollierten Notfallzugriff: je Organisation höchstens 60 Minuten, mit Step-up und Grund, Meldung an die Admins (#66).
