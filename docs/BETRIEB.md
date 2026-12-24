# Betrieb – EduKSX-Flow

## Im eigenen Docker (Test mit erfundenen Daten)

Voraussetzungen unter Windows: Git, Docker Desktop, dazu die [GitHub CLI](https://cli.github.com) (einmal `gh auth login`) zum
Mergen aus dem Script.

`scripts\flow-aktualisieren.cmd` doppelklicken. Das Script

1. zeigt die offenen Pull Requests und mergt den gewählten nach Rückfrage, sofern alle Prüfungen bestanden sind,
2. holt `main` und bricht ab, wenn es eigene, nicht eingecheckte Änderungen gibt,
3. baut das Image `eduksx-flow:local`,
4. ersetzt die Container; dabei entsteht zuerst eine Sicherung der Datenbank,
5. legt beim ersten Mal das Administrationskonto an und zeigt das Einmal-Passwort.

Startet der neue Stand nicht, läuft danach wieder der vorherige.

| Aufruf | Wirkung |
| --- | --- |
| `flow-aktualisieren.cmd -PullRequest 23` | diesen Pull Request vorschlagen |
| `flow-aktualisieren.cmd -OhneMerge` | nur `main` holen und ausrollen |
| `flow-aktualisieren.cmd -Zweig <name>` | einen anderen Zweig ansehen, ohne zu mergen |

Ohne Script, zum Beispiel unter Linux: `cd docker && docker compose up -d --build`, danach
`docker exec -it -u www-data eduksx-flow php artisan flow:konto-anlegen name@schule.example --rolle=admin --funktionen=SV,SL,ICT`.
Mit `--schulhaeuser=NORD` gilt das Konto nur für dieses Schulhaus.

## Einstellungen in `docker/.env`

Die Datei entsteht beim ersten Start und kommt nie ins Repository. `NAME_FILE=/pfad` liest jeden Wert aus einer Datei.

| Name | Vorgabe | Bedeutung |
| --- | --- | --- |
| `FLOW_PORT`, `FLOW_BIND` | 8090, 127.0.0.1 | Adresse auf diesem Rechner |
| `APP_URL` | http://localhost:8090 | öffentliche Adresse |
| `APP_ENV` | staging | `production` im Echtbetrieb: keine Simulation, keine Beispieldaten |
| `APP_STUFE` | dev | Stempel der Version: dev, beta, rc, stabil |
| `APP_KEY` | im Volume erzeugt | Schlüssel der Anwendung; geht er verloren, sind die zweiten Faktoren verloren |
| `SESSION_SECURE_COOKIE` | false lokal, sonst true | Cookies nur über HTTPS |
| `EDUKSX_ORGANIZATION_ID` | Entwicklungswert | UUID der Schule, Pflicht im Echtbetrieb |
| `EDUKSX_ERASURE_KEY` | leer | Schlüssel des Löschregisters, Pflicht im Echtbetrieb |
| `FLOW_GATEWAY` | simulated, in Produktion manual | Aufrufe an andere Module |
| `EDUKSX_MODULES` | leer | Module im Modulwechsel der Kopfzeile, JSON-Liste mit `module`, `name`, `url` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME` | log | Mailserver für Hinweise an Funktionspostfächer: `smtp`, Server, z. B. 587, `smtps` nur für Port 465 |
| `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | leer | Anmeldung am Mailserver und Absender; Passwort besser mit `MAIL_PASSWORD_FILE` |
| `FLOW_EVENT_TARGETS`, `FLOW_EVENT_KEY` | leer | Empfänger der Ereignisse und Schlüssel zum Signieren |

## Hinweise per E-Mail

1. Mailserver mit den Werten `MAIL_*` eintragen und die Container neu starten.
2. Unter «Funktionen» je Funktion ein Funktionspostfach erfassen, keine persönliche Adresse.
3. Unter «Einstellungen › Automatik» einschalten. Ohne Mailserver lehnt Flow das ab.

Der Versand läuft werktags um 07:00. Von Hand: `docker exec -u www-data eduksx-flow php artisan flow:hinweise-senden`.

## Echtbetrieb

Ein Echtbetrieb ist noch nicht freigegeben, siehe Prüfpunkte in [KONZEPT-FLOW](KONZEPT-FLOW.md) Abschnitt 8. Vorgesehen sind
PostgreSQL 18 (`docker/compose.postgres.yaml`), ein Reverse Proxy mit HTTPS davor und `APP_ENV=production`. Flow vertraut den
Kopfzeilen des Proxys; der Port des Containers darf darum nie direkt aus dem Netz erreichbar sein.

## Sicherung

| Datenbank | Was geschieht | Wiederherstellen |
| --- | --- | --- |
| SQLite | vor jedem Start des Containers und täglich um 01:30 eine Kopie in `storage/app/backups`, je Art die letzten zehn | siehe unten |
| PostgreSQL | nichts von selbst; der Betrieb sichert mit `pg_dump` | `pg_restore` in eine leere Datenbank |

Die Kopien liegen im selben Volume wie die Datenbank und sind nicht verschlüsselt. Sie schützen vor einem misslungenen Update,
nicht vor dem Verlust des Rechners. Der Schlüssel `APP_KEY` steht nicht in der Kopie und gehört getrennt aufbewahrt.

Mit SQLite gehen höchstens die Eingaben seit der letzten Kopie verloren, also bis zu 24 Stunden (RPO). Das Zurückspielen dauert
wenige Minuten (RTO). Beides gilt für diesen Aufbau; Ziele für den Echtbetrieb legt die Schule fest (**offen**).

### Wiederherstellen mit SQLite

Im Ordner `docker`:

```
docker compose stop
docker compose run --rm --no-deps --entrypoint sh app -c "ls storage/app/backups"
docker compose run --rm --no-deps --entrypoint php app docker/wiederherstellen.php storage/app/backups/<Datei> storage/app/database/flow.sqlite
docker compose up -d
```

Das Script prüft die Kopie zuerst und ändert nichts, wenn sie beschädigt ist. Den bisherigen Stand legt es als
`flow.sqlite.vorher-<Zeit>` daneben. Diese Datei enthält Personendaten: nach der Kontrolle löschen. Danach
`docker exec -u www-data eduksx-flow php artisan flow:aufraeumen` ausführen, damit abgelaufene Einträge aus der Kopie
wieder verschwinden, und seither gelöschte Konten nochmals löschen.

Eine Kopie von Hand: `docker exec -u www-data eduksx-flow php artisan flow:sichern`.

## Anmeldung mit Passkey

Ein Passkey gilt nur für die Adresse in `APP_URL`. Ändert der Name des Servers, richten alle ihren Passkey neu ein; Passwort und
Code gehen weiterhin. Ausser auf `localhost` braucht es HTTPS.

## Laufende Arbeiten

Der Container `eduksx-flow-scheduler` führt aus: `flow:motor` alle 15 Minuten, `flow:ereignisse-zustellen` jede Minute,
`flow:sichern` täglich um 01:30, `flow:aufraeumen` täglich um 03:20. Der Motor läuft zusätzlich nach jeder Aktion.

Überwachen: `/up` (läuft die Anwendung), `/health` (Datenbank und Prüfungen), Administration › System und Sicherungen.
