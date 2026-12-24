<?php

namespace App\Data;

use EduKSX\Core\Data\DataClass;
use EduKSX\Core\Data\DataClasses;
use EduKSX\Core\Data\Descriptions;
use EduKSX\Core\Database\TableKind;
use EduKSX\Core\Database\TableKinds;

/**
 * Datenwörterbuch: je Tabelle Art und Zweck, je Spalte Begriff und Datenklasse (DB-Standard A3a, A8, B2). Hieraus entstehen
 * die Kommentare in PostgreSQL, die Maskierung der Historie, das Datenverzeichnis und die Konformitätstests.
 */
final class Dictionary
{
    private const STANDARD = ['id', 'organization_id', 'lock_version', 'created_at', 'updated_at', 'created_by_id', 'updated_by_id'];

    /** @var array<string, array{kind: TableKind, immutable?: bool, about: array{0: string, 1: string, 2: string}, columns: array<string, array{0: string, 1: DataClass, 2?: string}>}> */
    private const TABLES = [
        'users' => [
            'kind' => TableKind::Main,
            'about' => ['Konten', 'Personen mit Zugang zu EduKSX-Flow', 'Anmeldung, Rolle und Funktionen'],
            'columns' => [
                'name' => ['Name', DataClass::Personal],
                'email' => ['E-Mail-Adresse (Anmeldename)', DataClass::Personal],
                'password' => ['Passwort als Hash', DataClass::Secret],
                'role' => ['Rolle in der Software', DataClass::Internal],
                'functions' => ['Organisatorische Funktionen', DataClass::Personal, 'Bestimmen die Zuständigkeit in Abläufen'],
                'sites' => ['Schulhäuser (Kürzel)', DataClass::Personal, 'Leer: alle. Begrenzen, welche Abläufe das Konto sieht'],
                'two_factor_secret' => ['Schlüssel des zweiten Faktors, verschlüsselt', DataClass::Secret],
                'two_factor_recovery_codes' => ['Wiederherstellungscodes als Hash, verschlüsselt', DataClass::Secret],
                'two_factor_confirmed_at' => ['Zweiter Faktor bestätigt am', DataClass::Internal],
                'two_factor_last_step' => ['Zuletzt verwendeter Zeitschritt', DataClass::Secret, 'Verhindert die doppelte Verwendung eines Codes'],
                'last_login_on' => ['Letzte Anmeldung (Tag)', DataClass::Personal],
                'disabled_at' => ['Gesperrt am', DataClass::Internal],
            ],
        ],
        'functions' => [
            'kind' => TableKind::Organization,
            'about' => ['Funktionen', 'Funktionen der Organisation, keine Personen', 'Zuständigkeit in Vorlagen und Abläufen'],
            'columns' => [
                'tooltip' => ['Kurzhinweis', DataClass::Internal],
                'color' => ['Farbe (Farbton der Oberfläche)', DataClass::Internal],
                'code' => ['Kürzel', DataClass::Internal],
                'name' => ['Bezeichnung', DataClass::Internal],
                'description' => ['Beschreibung', DataClass::Internal],
                'function_group' => ['Gruppe', DataClass::Internal],
                'superior_code' => ['Vorgesetzte Funktion (Kürzel)', DataClass::Internal, 'Ziel der Eskalation'],
                'is_external' => ['Extern', DataClass::Internal, 'Ohne Konto in Flow; andere erfassen für sie'],
                'mailbox' => ['Funktionspostfach', DataClass::Internal, 'Keine persönliche Adresse; erhält Hinweise ohne Namen'],
                'mailed_notice_id' => ['Letzte Mitteilung mit Hinweis per E-Mail', DataClass::Internal],
                'is_active' => ['Aktiv', DataClass::Internal],
                'position' => ['Reihenfolge', DataClass::Internal],
            ],
        ],
        'catalog_entries' => [
            'kind' => TableKind::Organization,
            'about' => ['Katalogeinträge', 'Kompetenzen, Aufgabenbereiche und Schulhäuser', 'Auswahllisten der Einstellungen'],
            'columns' => [
                'tooltip' => ['Kurzhinweis', DataClass::Internal],
                'color' => ['Farbe (Farbton der Oberfläche)', DataClass::Internal],
                'catalog' => ['Katalog', DataClass::Internal],
                'code' => ['Kürzel', DataClass::Internal],
                'name' => ['Bezeichnung', DataClass::Internal],
                'description' => ['Beschreibung', DataClass::Internal],
                'data' => ['Weitere Angaben', DataClass::Internal],
                'is_active' => ['Aktiv', DataClass::Internal],
                'position' => ['Reihenfolge', DataClass::Internal],
            ],
        ],
        'escalation_rules' => [
            'kind' => TableKind::Organization,
            'about' => ['Eskalationsstufen', 'Stufen je Fristart', 'Wer bei welchem Verzug informiert wird'],
            'columns' => [
                'tooltip' => ['Kurzhinweis', DataClass::Internal],
                'color' => ['Farbe (Farbton der Oberfläche)', DataClass::Internal],
                'code' => ['Kürzel', DataClass::Internal],
                'deadline_type' => ['Fristart', DataClass::Internal],
                'level' => ['Stufe', DataClass::Internal],
                'offset_days' => ['Tage nach der Frist', DataClass::Internal, 'Negativ: vor der Frist'],
                'recipient' => ['Empfang', DataClass::Internal],
                'recipient_function' => ['Bestimmte Funktion (Kürzel)', DataClass::Internal],
                'text' => ['Text der Mitteilung', DataClass::Internal],
                'is_active' => ['Aktiv', DataClass::Internal],
            ],
        ],
        'responsibility_tasks' => [
            'kind' => TableKind::Organization,
            'about' => ['Aufgaben im Funktionendiagramm', 'Aufgaben mit Kompetenzen je Funktion', 'Prüfung von Zuständigkeit, Betragsgrenze und Vier-Augen-Prinzip'],
            'columns' => [
                'number' => ['Nummer', DataClass::Internal],
                'title' => ['Bezeichnung', DataClass::Internal],
                'task_area' => ['Aufgabenbereich', DataClass::Internal],
                'assignments' => ['Kompetenzen je Funktion', DataClass::Internal, 'Kompetenz, Betragsgrenze, Vier-Augen-Prinzip, Delegation, Befristung'],
            ],
        ],
        'sources' => [
            'kind' => TableKind::Organization,
            'about' => ['Rechtsgrundlagen', 'Erlasse, auf die sich Schritte stützen', 'Nachweis und Prüfung nach Rechtsänderungen'],
            'columns' => [
                'code' => ['Kürzel', DataClass::Public],
                'title' => ['Titel', DataClass::Public],
                'url' => ['Fundstelle', DataClass::Public],
                'codex' => ['Angaben für den Abgleich mit Codex', DataClass::Public],
            ],
        ],
        'source_changes' => [
            'kind' => TableKind::Organization,
            'about' => ['Gemeldete Rechtsänderungen', 'Änderungen an Rechtsgrundlagen', 'Vorlagen zur Prüfung vormerken'],
            'columns' => [
                'source_code' => ['Rechtsgrundlage (Kürzel)', DataClass::Public],
                'change_type' => ['Art der Änderung', DataClass::Public],
                'valid_from' => ['In Kraft ab', DataClass::Public],
                'remark' => ['Bemerkung', DataClass::Internal],
                'reported_on' => ['Gemeldet am', DataClass::Internal],
                'codex_event_id' => ['Ereignis aus Codex', DataClass::Internal, 'Verhindert doppelte Meldungen'],
            ],
        ],
        'modules' => [
            'kind' => TableKind::Organization,
            'about' => ['Module', 'Module der Plattform mit Vorgängen für Flow', 'Aufrufe und Ereignisse'],
            'columns' => [
                'module_key' => ['Modulschlüssel', DataClass::Internal],
                'name' => ['Name', DataClass::Internal],
                'purpose' => ['Zweck', DataClass::Internal],
                'is_reachable' => ['Erreichbar', DataClass::Internal, 'Aus: Aufrufe schlagen fehl und lassen sich wiederholen'],
            ],
        ],
        'module_operations' => [
            'kind' => TableKind::Organization,
            'about' => ['Vorgänge der Module', 'Was Flow in anderen Modulen auslösen kann', 'Schritte vom Typ «Aufruf an Modul»'],
            'columns' => [
                'module_id' => ['Modul', DataClass::Internal],
                'operation_key' => ['Vorgang', DataClass::Internal],
                'title' => ['Bezeichnung', DataClass::Internal],
                'parameters' => ['Angaben an das Modul', DataClass::Internal],
                'results' => ['Ergebnisfelder', DataClass::Internal],
                'response_type' => ['Antwort', DataClass::Internal, 'Sofort oder als Rückmeldung'],
                'is_active' => ['Aktiv', DataClass::Internal],
            ],
        ],
        'module_events' => [
            'kind' => TableKind::Organization,
            'about' => ['Ereignisse der Module', 'Meldungen anderer Module', 'Automatischer Start von Abläufen'],
            'columns' => [
                'module_id' => ['Modul', DataClass::Internal],
                'event_key' => ['Ereignis', DataClass::Internal],
                'title' => ['Bezeichnung', DataClass::Internal],
                'event_type' => ['Art', DataClass::Internal],
                'payload_fields' => ['Mitgelieferte Felder', DataClass::Internal],
                'fixed_values' => ['Feste Startwerte', DataClass::Internal],
                'is_active' => ['Aktiv', DataClass::Internal],
            ],
        ],
        'templates' => [
            'kind' => TableKind::Organization,
            'about' => ['Ablaufvorlagen', 'Arbeitsstand jeder Vorlage', 'Bearbeiten, prüfen und freigeben'],
            'columns' => [
                'code' => ['Kürzel', DataClass::Internal],
                'version_number' => ['Version', DataClass::Internal],
                'title' => ['Bezeichnung', DataClass::Internal],
                'template_group' => ['Gruppe', DataClass::Internal],
                'status' => ['Status', DataClass::Internal],
                'description' => ['Beschreibung', DataClass::Internal],
                'process_number' => ['Prozessnummer', DataClass::Internal],
                'process_category' => ['Prozessart', DataClass::Internal],
                'protection_need' => ['Schutzbedarf', DataClass::Internal],
                'review_interval_months' => ['Prüfperiode', DataClass::Internal],
                'last_review_on' => ['Zuletzt geprüft am', DataClass::Internal],
                'review_due_reason' => ['Anlass für eine vorgezogene Prüfung', DataClass::Internal],
                'valid_from' => ['Gültig ab', DataClass::Internal],
                'valid_until' => ['Gültig bis', DataClass::Internal],
                'process_documents' => ['Unterlagen zum Prozess', DataClass::Internal],
                'released_at' => ['Freigegeben am', DataClass::Internal],
                'released_by_id' => ['Freigegeben von', DataClass::Personal],
                'origin' => ['Herkunft', DataClass::Internal],
                'origin_version' => ['Version der Bibliothek', DataClass::Internal],
                'origin_base' => ['Übernommene Fassung der Bibliothek', DataClass::Internal, 'Grundlage für den Vergleich bei Aktualisierungen'],
                'content' => ['Startfelder, Schritte und Auslöser', DataClass::Internal],
            ],
        ],
        'template_versions' => [
            'kind' => TableKind::Organization, 'immutable' => true,
            'about' => ['Freigegebene Fassungen', 'Jede freigegebene Version einer Vorlage, unveränderlich', 'Start von Abläufen und Versionsvergleich'],
            'columns' => [
                'template_id' => ['Vorlage', DataClass::Internal],
                'version_number' => ['Version', DataClass::Internal],
                'title' => ['Bezeichnung', DataClass::Internal],
                'released_at' => ['Freigegeben am', DataClass::Internal],
                'released_by_id' => ['Freigegeben von', DataClass::Personal],
                'change_reason' => ['Grund der Änderung', DataClass::Internal],
                'content' => ['Startfelder, Schritte und Auslöser', DataClass::Internal],
            ],
        ],
        'template_reviews' => [
            'kind' => TableKind::Organization, 'immutable' => true,
            'about' => ['Prozessreviews', 'Durchgeführte Prüfungen von Vorlagen, unveränderlich', 'Nachweis der regelmässigen Prüfung'],
            'columns' => [
                'template_id' => ['Vorlage', DataClass::Internal],
                'reviewed_on' => ['Geprüft am', DataClass::Internal],
                'outcome' => ['Ergebnis', DataClass::Internal],
                'remark' => ['Bemerkung', DataClass::Internal],
                'occasion' => ['Anlass', DataClass::Internal],
            ],
        ],
        'runs' => [
            'kind' => TableKind::Organization,
            'about' => ['Abläufe', 'Laufende und abgeschlossene Abläufe', 'Steuerung und Nachweis'],
            'columns' => [
                'site_code' => ['Schulhaus (Kürzel)', DataClass::Internal, 'Leer: ganze Schule'],
                'number' => ['Nummer', DataClass::Internal],
                'template_id' => ['Vorlage', DataClass::Internal],
                'template_code' => ['Vorlage (Kürzel)', DataClass::Internal],
                'template_version' => ['Version der Vorlage', DataClass::Internal],
                'title' => ['Bezeichnung', DataClass::Internal],
                'reference_date_label' => ['Bezeichnung des Stichtags', DataClass::Internal],
                'reference_on' => ['Stichtag', DataClass::Personal],
                'context' => ['Startwerte', DataClass::Personal, 'Können den Namen der betroffenen Person enthalten'],
                'status' => ['Status', DataClass::Internal],
                'started_on' => ['Gestartet am', DataClass::Internal],
                'completed_on' => ['Abgeschlossen am', DataClass::Internal],
                'cancelled_on' => ['Abgebrochen am', DataClass::Internal],
                'cancel_reason' => ['Grund des Abbruchs', DataClass::Personal],
                'trigger_source' => ['Auslöser', DataClass::Internal],
                'planner_date_id' => ['Termin aus dem Planner', DataClass::Internal],
                'parent_run_id' => ['Hauptablauf', DataClass::Internal],
                'parent_step_code' => ['Schritt des Hauptablaufs', DataClass::Internal],
                'process_owners' => ['Prozessverantwortung (Funktionen)', DataClass::Internal],
            ],
        ],
        'run_steps' => [
            'kind' => TableKind::Organization,
            'about' => ['Schritte der Abläufe', 'Eigene Kopie der Schritte je Ablauf', 'Aufgaben, Fristen und Ergebnisse'],
            'columns' => [
                'run_id' => ['Ablauf', DataClass::Internal],
                'code' => ['Kürzel', DataClass::Internal],
                'position' => ['Reihenfolge', DataClass::Internal],
                'title' => ['Bezeichnung', DataClass::Internal],
                'role_code' => ['Zuständige Funktion', DataClass::Internal],
                'offset_days' => ['Tage zum Stichtag', DataClass::Internal],
                'predecessors' => ['Vorgänger', DataClass::Internal],
                'informed' => ['Zu informierende Funktionen', DataClass::Internal],
                'step_type' => ['Aufgabentyp', DataClass::Internal],
                'deadline_type' => ['Fristart', DataClass::Internal],
                'options' => ['Auswahl der Entscheidung', DataClass::Internal],
                'form_fields' => ['Felder des Formulars', DataClass::Internal, 'Aus der Vorlage; die Eingaben stehen im Ergebnis'],
                'operation_key' => ['Vorgang des Moduls', DataClass::Internal],
                'parameter_template' => ['Angaben an das Modul, mit Platzhaltern', DataClass::Internal],
                'parameters' => ['Angaben an das Modul, aufgelöst', DataClass::Personal],
                'is_automatic' => ['Automatisch', DataClass::Internal],
                'condition' => ['Bedingung', DataClass::Internal],
                'responsibility_number' => ['Aufgabe im Funktionendiagramm', DataClass::Internal],
                'source_text' => ['Rechtsgrundlage', DataClass::Internal],
                'sub_template_code' => ['Vorlage des Unterprozesses', DataClass::Internal],
                'sub_offset_days' => ['Versatz des Unterprozesses in Tagen', DataClass::Internal],
                'approval_roles' => ['Mitgenehmigende Funktionen', DataClass::Internal],
                'approval_quorum' => ['Nötige Genehmigungen', DataClass::Internal],
                'status' => ['Status', DataClass::Internal],
                'result' => ['Ergebnis', DataClass::Personal],
                'error' => ['Fehlermeldung', DataClass::Internal],
                'remark' => ['Bemerkung', DataClass::Personal],
                'done_on' => ['Erledigt am', DataClass::Internal],
                'done_by' => ['Erledigt durch', DataClass::Personal],
                'delegated_to' => ['Delegiert an (Funktion)', DataClass::Internal],
                'child_run_id' => ['Unterprozess', DataClass::Internal],
                'escalation_levels' => ['Gemeldete Eskalationsstufen', DataClass::Internal],
                'is_branch_skipped' => ['Mit dem Zweig entfallen', DataClass::Internal],
                'is_added' => ['Zusätzlich eingefügt', DataClass::Internal],
                'is_forced' => ['Bedingung aufgehoben', DataClass::Internal],
                'is_manual_only' => ['Nur von Hand', DataClass::Internal],
                'competence_checked' => ['Kompetenz geprüft', DataClass::Internal],
                'authority_change' => ['Wechsel der Zuständigkeit', DataClass::Internal],
                'approval_votes' => ['Stimmen der Genehmigung', DataClass::Personal],
                'four_eyes' => ['Erste und zweite Prüfung', DataClass::Personal],
            ],
        ],
        'substitutions' => [
            'kind' => TableKind::Organization,
            'about' => ['Stellvertretungen', 'Vertretung zwischen Funktionen', 'Aufgaben und Mitteilungen in Vertretung'],
            'columns' => [
                'function_code' => ['Vertretene Funktion', DataClass::Internal],
                'substitute_code' => ['Vertretende Funktion', DataClass::Internal],
                'valid_from' => ['Gültig ab', DataClass::Internal],
                'valid_until' => ['Gültig bis', DataClass::Internal],
                'reason' => ['Bemerkung', DataClass::Internal, 'Keine Angaben zur Gesundheit'],
            ],
        ],
        'planner_dates' => [
            'kind' => TableKind::Organization,
            'about' => ['Termine aus EduKSX-Planner', 'Gemeldete Termine der Organisation', 'Start von Abläufen und Anzeige des Stichtags'],
            'columns' => [
                'external_id' => ['Kennung im Planner', DataClass::Internal],
                'series_key' => ['Terminreihe', DataClass::Internal, 'Bezug der Auslöser in Vorlagen'],
                'title' => ['Bezeichnung', DataClass::Internal],
                'occurs_on' => ['Datum', DataClass::Internal],
                'is_cancelled' => ['Abgesagt', DataClass::Internal],
            ],
        ],
        'run_journal_entries' => [
            'kind' => TableKind::Log,
            'about' => ['Journal der Abläufe', 'Entscheide und Eingriffe je Ablauf, nur anhängend', 'Nachvollziehbarkeit'],
            'columns' => [
                'run_id' => ['Ablauf', DataClass::Internal],
                'day' => ['Tag', DataClass::Internal],
                'actor_label' => ['Wer (Name, Funktion)', DataClass::Personal],
                'entry_type' => ['Art', DataClass::Internal],
                'text' => ['Text', DataClass::Personal],
                'reason' => ['Begründung', DataClass::Personal],
            ],
        ],
        'operation_calls' => [
            'kind' => TableKind::Log,
            'about' => ['Aufrufprotokoll', 'Aufrufe an andere Module, nur anhängend', 'Nachweis und Fehlersuche'],
            'columns' => [
                'run_id' => ['Ablauf', DataClass::Internal],
                'step_code' => ['Schritt', DataClass::Internal],
                'title' => ['Bezeichnung', DataClass::Internal],
                'operation_key' => ['Vorgang', DataClass::Internal],
                'parameters' => ['Angaben an das Modul', DataClass::Personal],
                'status' => ['Status', DataClass::Internal],
                'response' => ['Antwort', DataClass::Personal],
                'day' => ['Tag', DataClass::Internal],
            ],
        ],
        'notices' => [
            'kind' => TableKind::Log,
            'about' => ['Mitteilungen', 'Mitteilungen an Funktionen, nur anhängend', 'Information der Beteiligten'],
            'columns' => [
                'function_code' => ['Funktion', DataClass::Internal],
                'run_id' => ['Ablauf', DataClass::Internal],
                'day' => ['Tag', DataClass::Internal],
                'text' => ['Text', DataClass::Personal],
            ],
        ],
        'trigger_events' => [
            'kind' => TableKind::Log,
            'about' => ['Auslöseprotokoll', 'Automatische Starts und doppelte Meldungen, nur anhängend', 'Nachvollziehbarkeit der Automatik'],
            'columns' => [
                'source' => ['Quelle', DataClass::Internal],
                'template_code' => ['Vorlage', DataClass::Internal],
                'run_id' => ['Ablauf', DataClass::Internal],
                'outcome' => ['Ergebnis', DataClass::Internal],
                'text' => ['Text', DataClass::Personal],
                'day' => ['Tag', DataClass::Internal],
            ],
        ],
        'outgoing_events' => [
            'kind' => TableKind::Helper,
            'about' => ['Postausgang', 'Ereignisse an andere Module, nur Kennungen', 'Zustellung mit Wiederholung'],
            'columns' => [
                'event_id' => ['Kennung des Ereignisses', DataClass::Internal, 'Empfänger erkennen daran Wiederholungen'],
                'target_module' => ['Empfänger', DataClass::Internal],
                'type' => ['Art', DataClass::Internal],
                'payload' => ['Angaben', DataClass::Internal, 'Nur Kennungen, keine Personendaten'],
                'status' => ['Stand', DataClass::Internal],
                'attempts' => ['Versuche', DataClass::Internal],
                'next_attempt_at' => ['Nächster Versuch', DataClass::Internal],
                'delivered_at' => ['Zugestellt am', DataClass::Internal],
                'last_error' => ['Letzter Fehler', DataClass::Internal, 'Ohne Inhalte der Antwort'],
            ],
        ],
        'trigger_keys' => [
            'kind' => TableKind::Helper,
            'about' => ['Schlüssel gegen doppelten Start', 'Ein Eintrag je Auslöser und Ablauf', 'Schutz vor doppeltem Start'],
            'columns' => [
                'trigger_key' => ['Schlüssel', DataClass::Internal, 'Bezeichnung nur als Prüfwert'],
                'run_id' => ['Ablauf', DataClass::Internal],
            ],
        ],
    ];

    public static function register(): void
    {
        $descriptions = $classes = $kinds = [];
        foreach (self::TABLES as $table => $definition) {
            $isLog = $definition['kind'] === TableKind::Log;
            $columns = $data = [];
            foreach ($definition['columns'] as $column => $about) {
                $columns[$column] = isset($about[2]) ? [$about[0], $about[2]] : $about[0];
                $data[$column] = $about[1];
            }
            foreach ($isLog ? ['id', 'event_id', 'organization_id', 'occurred_at'] : self::STANDARD as $column) {
                $data[$column] ??= in_array($column, ['created_by_id', 'updated_by_id'], true) ? DataClass::Personal : DataClass::Internal;
            }
            if ($isLog) {
                $columns['occurred_at'] = 'Zeitpunkt';
            }
            $descriptions[$table] = ['table' => $definition['about'], 'columns' => $columns];
            $classes[$table] = $data;
            $kinds[$table] = ($definition['immutable'] ?? false) ? ['kind' => $definition['kind'], 'immutable' => true] : $definition['kind'];
        }
        Descriptions::define($descriptions);
        DataClasses::define($classes);
        TableKinds::define($kinds);
    }
}
