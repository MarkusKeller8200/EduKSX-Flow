<?php

namespace App\Support;

use EduKSX\Core\Settings\Settings;

/** Einstellungen der Administration (Baustein Settings von eduksx/core): gespeichert nur Abweichungen von der Vorgabe. */
final class FlowSettings
{
    public const RETENTION = 'retention.completed_runs_days';

    public const LOG_RETENTION = 'retention.logs_days';

    public const PLANNER_AUTOSTART = 'triggers.planner';

    public const NOTICE_MAIL = 'notices.mail';

    public const SEARCH_INDEX = 'search_index.enabled';

    public const OPERATOR = ['operator.name', 'operator.address', 'operator.postal', 'operator.email', 'operator.website', 'operator.privacy_contact', 'operator.privacy_url'];

    public const LINKS = ['links.pages', 'links.donate', 'links.issues'];

    public static function define(Settings $settings): void
    {
        $text = fn (string $label, string $group, string $hint = '', string $default = '', int $max = 200): array => ['type' => 'text', 'label' => $label, 'group' => $group, 'hint' => $hint, 'default' => $default, 'max' => $max];
        $url = fn (string $label, string $group, string $hint, string $default = ''): array => [...$text($label, $group, $hint, $default), 'pattern' => '#^(https://[^\s<>"]+)?$#', 'pattern_hint' => 'nur Adressen mit https://'];

        $settings->define('operator.name', $text('Name der Organisation', 'Betreiber', 'Erscheint im Impressum und in der Seitenleiste.'));
        $settings->define('operator.address', $text('Strasse', 'Betreiber'));
        $settings->define('operator.postal', $text('PLZ und Ort', 'Betreiber'));
        $settings->define('operator.email', [...$text('E-Mail (Funktionsadresse)', 'Betreiber', 'Keine persönliche Adresse.'), 'pattern' => '/^([^@\s]+@[^@\s]+\.[^@\s]+)?$/', 'pattern_hint' => 'keine gültige E-Mail-Adresse']);
        $settings->define('operator.website', $url('Website', 'Betreiber', ''));
        $settings->define('operator.privacy_contact', $text('Kontakt für Datenschutz', 'Betreiber', 'Stelle oder Funktionsadresse für Auskunft, Berichtigung und Löschung.'));
        $settings->define('operator.privacy_url', $url('Datenschutzerklärung der Organisation', 'Betreiber', 'Ergänzt die Angaben zur Software unter «Datenschutz».'));

        $settings->define(self::PLANNER_AUTOSTART, ['type' => 'bool', 'label' => 'Abläufe durch Termine aus EduKSX-Planner automatisch starten', 'default' => true, 'group' => 'Automatik', 'hint' => 'Aus: Verknüpfte Abläufe starten nur von Hand.']);
        $settings->define(self::NOTICE_MAIL, ['type' => 'bool', 'label' => 'Funktionspostfächer per E-Mail auf neue Mitteilungen hinweisen', 'default' => false, 'group' => 'Automatik', 'hint' => 'Höchstens eine E-Mail je Werktag und Funktion, ohne Namen. Braucht einen Mailserver und ein Postfach unter «Funktionen».']);
        $settings->define(self::RETENTION, ['type' => 'int', 'label' => 'Abgeschlossene Abläufe löschen nach (Tagen)', 'default' => 730, 'min' => 30, 'max' => 3650, 'group' => 'Aufbewahrung', 'hint' => 'Vorgabe 2 Jahre. Massgebend sind die Aufbewahrungsvorschriften der Organisation; Akten gehören in die Geschäftsverwaltung, nicht in Flow.']);
        $settings->define(self::LOG_RETENTION, ['type' => 'int', 'label' => 'Mitteilungen, Auslöseprotokoll und gesperrte Konten löschen nach (Tagen)', 'default' => 365, 'min' => 30, 'max' => 3650, 'group' => 'Aufbewahrung', 'hint' => '']);

        $settings->define('links.pages', $url('Projektseite', 'Verweise', 'Link «GitHub Pages» in der Fusszeile; leer = kein Link.', 'https://markuskeller8200.github.io/EduKSX-Flow/'));
        $settings->define('links.donate', $url('Spendenlink', 'Verweise', 'Einfacher Link ohne eingebettete Inhalte; leer = kein Link.', 'https://ko-fi.com/markussxch'));
        $settings->define('links.issues', $url('Fehler melden', 'Verweise', 'Adresse für Fehlermeldungen; leer = kein Link.', 'https://github.com/MarkusKeller8200/EduKSX-Flow/issues'));
        $settings->define(self::SEARCH_INDEX, ['type' => 'bool', 'label' => 'Öffentliche Seiten in Suchmaschinen', 'default' => false, 'group' => 'Suchmaschinen', 'hint' => 'Betrifft nur Hilfe, Rechtliches und ähnliche Seiten, nie Abläufe.']);

        $settings->define(Today::SETTING, [...$text('Testtag', 'Simulation', 'Nur ausserhalb der Produktion: Fristen und automatische Starts mit diesem Tag durchspielen.', '', 10), 'pattern' => '/^(\d{4}-\d{2}-\d{2})?$/', 'pattern_hint' => 'Datum als JJJJ-MM-TT']);
        Appearance::define($settings);
    }
}
