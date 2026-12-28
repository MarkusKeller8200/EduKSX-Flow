# Lizenzen

Eigene Einschätzungen (Rechte am Code, Dienste, Vorlagen) gehören hierher; beim Neuerzeugen ersetzt `third_party.py --lizenzen` nur den markierten Block unten.

## Komponenten und Lizenzen

<!-- third-party:liste -->

Erzeugt aus `docs/third-party.json` mit `python3 .github/blueprint/third_party.py --lizenzen`. Die Spalte «Vermarkten» sagt, ob ein vermarktetes bzw. kostenpflichtiges Angebot die Komponente so einsetzen darf.

### Dieses Projekt

| Komponente                                                     | Verwendung     | Lizenz            | Vermarkten |
| -------------------------------------------------------------- | -------------- | ----------------- | ---------- |
| [EduKSX-Flow](https://github.com/MarkusKeller8200/EduKSX-Flow) | Dieses Projekt | AGPL-3.0-or-later | ❔ offen   |

### Im Programm bzw. auf dem Server enthalten

| Komponente                                                                | Verwendung                                                                 | Lizenz                  | Vermarkten         |
| ------------------------------------------------------------------------- | -------------------------------------------------------------------------- | ----------------------- | ------------------ |
| [eduksx/core](https://github.com/MarkusKeller8200/EduKSX-Core)            | Bibliothek der Plattform: Rechte, Protokolle, API-Regeln, Einstellungen    | MIT                     | ✅ frei            |
| [inertiajs/inertia-laravel](https://github.com/inertiajs/inertia-laravel) | Verbindung von Server und Oberfläche                                       | MIT                     | ✅ frei            |
| [web-auth/webauthn-lib](https://github.com/web-auth/webauthn-lib)         | Prüfung der Passkeys (WebAuthn) auf dem Server, mit ihren Teilbibliotheken | MIT                     | ✅ frei            |
| [laravel/framework](https://laravel.com)                                  | Framework des Servers                                                      | MIT                     | ✅ frei            |
| [laravel/tinker](https://github.com/laravel/tinker)                       | Konsole für den Betrieb                                                    | MIT                     | ✅ frei            |
| [@eduksx/ui](https://www.npmjs.com/package/@eduksx/ui)                    | Bausteine und Farben der Oberfläche                                        | MIT                     | ✅ frei            |
| [@inertiajs/react](https://www.npmjs.com/package/@inertiajs/react)        | Verbindung von Server und Oberfläche                                       | MIT                     | ✅ frei            |
| [clsx](https://www.npmjs.com/package/clsx)                                | CSS-Klassen zusammensetzen                                                 | MIT                     | ✅ frei            |
| [react](https://www.npmjs.com/package/react)                              | Oberfläche                                                                 | MIT                     | ✅ frei            |
| [react-dom](https://www.npmjs.com/package/react-dom)                      | Oberfläche                                                                 | MIT                     | ✅ frei            |
| [tailwind-merge](https://www.npmjs.com/package/tailwind-merge)            | CSS-Klassen zusammensetzen                                                 | MIT                     | ✅ frei            |
| [tailwindcss](https://www.npmjs.com/package/tailwindcss)                  | Gestaltung                                                                 | MIT                     | ✅ frei            |
| [tw-animate-css](https://www.npmjs.com/package/tw-animate-css)            | Animationen                                                                | MIT                     | ✅ frei            |
| [PHP 8.5 mit Apache (Docker-Image)](https://hub.docker.com/_/php)         | Laufzeit im Image                                                          | PHP-3.01 und Apache-2.0 | 🔶 mit Bedingungen |
| [PostgreSQL 18](https://www.postgresql.org/)                              | Datenbank im Betrieb                                                       | PostgreSQL              | ✅ frei            |

### Bau, Tests und Entwicklung (nicht ausgeliefert)

| Komponente                                                                               | Verwendung                              | Lizenz       | Vermarkten         |
| ---------------------------------------------------------------------------------------- | --------------------------------------- | ------------ | ------------------ |
| [fakerphp/faker](https://github.com/FakerPHP/Faker)                                      | Tests und Prüfungen                     | MIT          | ✅ frei            |
| [larastan/larastan](https://github.com/larastan/larastan)                                | Tests und Prüfungen                     | MIT          | ✅ frei            |
| [laravel/pail](https://github.com/laravel/pail)                                          | Tests und Prüfungen                     | MIT          | ✅ frei            |
| [laravel/pao](https://github.com/laravel/pao)                                            | Tests und Prüfungen                     | MIT          | ✅ frei            |
| [laravel/pint](https://laravel.com)                                                      | Tests und Prüfungen                     | MIT          | ✅ frei            |
| [mockery/mockery](https://github.com/mockery/mockery)                                    | Tests und Prüfungen                     | BSD-3-Clause | ✅ frei            |
| [nunomaduro/collision](https://github.com/nunomaduro/collision)                          | Tests und Prüfungen                     | MIT          | ✅ frei            |
| [phpunit/phpunit](https://phpunit.de/)                                                   | Tests und Prüfungen                     | BSD-3-Clause | ✅ frei            |
| [@inertiajs/vite](https://www.npmjs.com/package/@inertiajs/vite)                         | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [@tailwindcss/vite](https://www.npmjs.com/package/@tailwindcss/vite)                     | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [@types/react](https://www.npmjs.com/package/@types/react)                               | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [@types/react-dom](https://www.npmjs.com/package/@types/react-dom)                       | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [@vitejs/plugin-react](https://www.npmjs.com/package/@vitejs/plugin-react)               | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [laravel-vite-plugin](https://www.npmjs.com/package/laravel-vite-plugin)                 | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [typescript](https://www.npmjs.com/package/typescript)                                   | Bau der Oberfläche                      | Apache-2.0   | ✅ frei            |
| [vite](https://www.npmjs.com/package/vite)                                               | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [@rolldown/plugin-babel](https://www.npmjs.com/package/@rolldown/plugin-babel)           | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [@types/node](https://www.npmjs.com/package/@types/node)                                 | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [babel-plugin-react-compiler](https://www.npmjs.com/package/babel-plugin-react-compiler) | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [vite-plus](https://www.npmjs.com/package/vite-plus)                                     | Bau der Oberfläche                      | MIT          | ✅ frei            |
| [@axe-core/playwright](https://www.npmjs.com/package/@axe-core/playwright)               | Prüfung der Barrierefreiheit auf GitHub | MPL-2.0      | 🔶 mit Bedingungen |

<!-- /third-party:liste -->
