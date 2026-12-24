<?php

namespace App\Data;

use EduKSX\Core\Data\Purposes as CorePurposes;

/** Zwecke, Grundlagen und Fristen der Bearbeitung (IDG Kanton Zürich); Vorschlag, die Organisation prüft und bestätigt ihn. */
final class Purposes
{
    public static function register(): void
    {
        CorePurposes::define([
            'runs' => [
                'purpose' => 'Verwaltungsabläufe der Schule steuern und nachweisen',
                'basis' => '§ 8 IDG, gesetzliche Aufgabe der Schulgemeinde (VSG, LPG, GG) – ZU PRÜFEN',
                'scope' => 'organization',
                'subjects' => 'Mitarbeitende, Lernende, Geschäftspartner, soweit ein Ablauf sie betrifft; bearbeitende Personen',
                'recipients' => 'Beteiligte Funktionen der Organisation; angebundene Module, soweit ein Schritt sie aufruft',
                'retention' => 'Abgeschlossene und abgebrochene Abläufe nach Einstellung, Vorgabe 2 Jahre (flow:aufraeumen, täglich)',
                'tables' => ['runs', 'run_steps', 'run_journal_entries', 'operation_calls', 'trigger_keys', 'outgoing_events'],
                'operations' => ['runs.start', 'runs.confirm', 'runs.intervene', 'persons.export'],
            ],
            'notices' => [
                'purpose' => 'Beteiligte informieren und automatische Starts nachvollziehen',
                'basis' => '§ 8 IDG, gesetzliche Aufgabe der Schulgemeinde – ZU PRÜFEN',
                'scope' => 'organization',
                'subjects' => 'Personen, die ein Ablauf betrifft',
                'recipients' => 'Beteiligte Funktionen der Organisation',
                'retention' => 'Nach Einstellung, Vorgabe 1 Jahr; mit dem Ablauf',
                'tables' => ['notices', 'trigger_events'],
                'operations' => ['notices.read'],
            ],
            'templates' => [
                'purpose' => 'Abläufe, Zuständigkeiten und Rechtsgrundlagen der Organisation festhalten und prüfen',
                'basis' => '§ 8 IDG, Organisation der Schulgemeinde (GG) – ZU PRÜFEN',
                'scope' => 'organization',
                'subjects' => 'Keine; Angaben zu freigebenden Personen',
                'recipients' => 'Mitarbeitende der Organisation',
                'retention' => 'Solange die Vorlage besteht; freigegebene Fassungen bleiben als Nachweis',
                'tables' => ['templates', 'template_versions', 'template_reviews', 'functions', 'catalog_entries', 'escalation_rules', 'responsibility_tasks', 'sources', 'source_changes', 'modules', 'module_operations', 'module_events', 'planner_dates', 'substitutions'],
                'operations' => ['templates.release', 'templates.review'],
            ],
            'accounts' => [
                'purpose' => 'Zugang nur für Berechtigte und Nachweis der Zugriffe',
                'basis' => '§ 7 IDG (Informationssicherheit)',
                'scope' => 'organization',
                'subjects' => 'Mitarbeitende mit Konto',
                'recipients' => 'Administration der Organisation',
                'retention' => 'Konto bis zum Austritt; Sicherheitsprotokoll 1 Jahr',
                'tables' => ['users', 'service_accounts', 'service_account_tokens', 'service_account_audit'],
                'operations' => ['users.manage', 'auth.login'],
            ],
        ]);
    }
}
