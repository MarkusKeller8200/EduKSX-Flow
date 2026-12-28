<?php

/*
| Einstellungen von eduksx/core für dieses Modul. Was hier fehlt, gilt nach vendor/eduksx/core/config/eduksx.php.
*/
return [
    'module' => 'flow',

    'version' => env('EDUKSX_VERSION'),

    // Modulwechsel in der Kopfzeile: JSON-Liste, z. B. [{"module":"codex","name":"Codex","url":"https://codex.example.ch"}]
    'modules' => json_decode((string) env('EDUKSX_MODULES', '[]'), true) ?: [],

    'manifest' => [
        'name' => 'EduKSX-Flow',
        'operation_mode' => 'isolated',
        'api_versions' => ['v1'],
        'scopes_offered' => ['flow:modules.write', 'flow:operation_calls.write', 'flow:deadlines.read'],
        'scopes_required' => [],
        'roles' => [],
        'events_emitted' => ['flow.operation.invoked', 'flow.run.completed', 'flow.step.escalated', 'flow.template.review_due'],
        'events_consumed' => ['planner.event.changed', 'codex.act_version.created'],
        'classification' => 'confidential',
        'standards' => ['db' => '1.5', 'api' => '1.3'],
        'data_license' => null,
        'urls' => [
            'openapi' => '/openapi/flow-v1.json',
            'docs' => '/api/docs',
            'security_contact' => 'https://github.com/MarkusKeller8200/EduKSX-Flow/security',
        ],
        'ui' => null,
    ],

    /*
    | Rechte je Rolle. Was eine Person in einem Ablauf tun darf, hängt zusätzlich von ihrer Funktion ab (SV, SL …): App\Access\Permissions.
    */
    'access' => [
        'abilities' => [
            'runs.read' => ['scope_action' => 'read', 'label' => 'Abläufe und Aufgaben der eigenen Funktion lesen'],
            'templates.read' => ['scope_action' => 'read', 'label' => 'Ablaufvorlagen, Funktionendiagramm und Rechtsgrundlagen lesen'],
            'runs.write' => ['scope_action' => 'write', 'label' => 'Abläufe starten und Schritte erledigen'],
            'templates.write' => ['scope_action' => 'write', 'label' => 'Ablaufvorlagen entwerfen, prüfen und freigeben (nach Funktion)'],
            'catalogs.write' => ['scope_action' => 'write', 'label' => 'Funktionendiagramm, Stammdaten und Stellvertretungen bearbeiten (nach Funktion)'],
            'logs.read' => ['scope_action' => 'read', 'label' => 'Aufrufprotokoll und Auslöser lesen (nur Abläufe der eigenen Funktion)'],
            'deadlines.read' => ['scope_action' => 'read', 'label' => 'Fristen offener Schritte ohne Namen lesen (EduKSX-Planner)'],
            'modules.write' => ['scope_action' => 'write', 'label' => 'Vorgänge und Ereignisse eines Moduls im Register melden'],
            'operation_calls.write' => ['scope_action' => 'write', 'label' => 'Aufrufe an das eigene Modul abholen und beantworten'],
            'administration.access' => ['scope_action' => 'admin', 'label' => 'Administration öffnen'],
            'users.manage' => ['scope_action' => 'admin', 'label' => 'Konten, Rollen und Funktionen verwalten'],
            'settings.write' => ['scope_action' => 'admin', 'label' => 'Einstellungen ändern'],
            'persons.read_sensitive' => ['scope_action' => 'read', 'label' => 'Auskunft: Abläufe zu einer Person zusammenstellen', 'class' => 'privileged', 'sensitive' => true],
        ],
        'roles' => [
            'reader' => ['runs.read', 'templates.read', 'logs.read', 'deadlines.read'],
            'editor' => ['reader', 'runs.write', 'templates.write', 'catalogs.write'],
            'admin' => ['editor', 'modules.write', 'operation_calls.write', 'administration.access', 'users.manage', 'settings.write', 'persons.read_sensitive'],
        ],
    ],

    'service_accounts' => [
        'ident' => ['enabled' => false, 'audience' => null, 'per_minute' => 120, 'organizations' => null, 'platform' => false],
        'technical_scopes' => [],
        'check_responsible' => (bool) env('EDUKSX_SERVICE_ACCOUNTS_CHECK_RESPONSIBLE', false),
        'privileged_scopes' => null,
        'scopes' => [],
        'scope_abilities' => [],
        'ability' => 'users.manage',
        'manage_all_ability' => 'users.manage',
        'legacy_prefixes' => [],
        'legacy_scopes' => [],
        'stored_aliases' => [],
        'models' => ['account' => null, 'token' => null, 'audit' => null],
        'tables' => ['accounts' => 'service_accounts', 'tokens' => 'service_account_tokens', 'audit' => 'service_account_audit'],
    ],

    'logging' => [
        // Startwerte und Ergebnisse von Abläufen nennen Personen, Beträge und Orte
        'mask_keys' => ['email', 'name', 'token', 'code', 'context', 'parameters', 'parameter_template', 'result', 'response', 'person', 'betrag', 'remark', 'reason', 'done_by', 'text', 'values', 'cancel_reason'],
        'package' => [
            'public_key' => env('EDUKSX_SUPPORT_PUBLIC_KEY'),
            'sources' => null,
            'directory' => null,
            'max_days' => 31,
            'max_bytes' => 20 * 1024 * 1024,
            'retention_days' => 30,
        ],
    ],

    'auth' => [
        'local' => (bool) env('EDUKSX_AUTH_LOCAL', true),
        'admin_paths' => ['admin', 'admin/*'],
        'login_path' => '/anmelden',
        'password_blocklist' => env('EDUKSX_PASSWORD_BLOCKLIST'),
        'step_up_minutes' => 10,
        'passkeys' => ['rp_id' => null, 'rp_name' => null, 'origins' => []],
    ],

    // Löschregister: Diese Zeilen löscht eine Wiederherstellung erneut, wenn das Konto nach der Sicherung gelöscht wurde
    'erasure' => [
        'key' => env('EDUKSX_ERASURE_KEY'),
        'previous_keys' => [],
        'path' => env('EDUKSX_ERASURE_PATH'),
        'targets' => ['account' => ['access_assignments.subject', 'users.id', 'auth_passkeys.account_id', 'data_changes.subject_id[subject_type=users]']],
    ],

    /*
    | Prüfungen der Seite «System». Ohne «mail»: Hinweise an Funktionspostfächer sind freiwillig (KONZEPT-FLOW 3.3).
    */
    'system' => [
        'checks' => ['app_key', 'debug', 'url', 'secure_cookies', 'database', 'storage', 'queue', 'health', 'backup', 'erasure', 'ident_reconciliation', 'platform_audit'],
        'environment' => [],
        'update_check' => (bool) env('EDUKSX_UPDATE_CHECK', false),
        'update_repo' => env('EDUKSX_UPDATE_REPO'),
    ],

    /*
    | Suchmaschinen: nur öffentliche Seiten, nur in Produktion und nur, wenn die Administration es einschaltet.
    */
    'search_index' => [
        'enabled' => true,
        'public_paths' => ['/hilfe', '/rechtliches', '/datenschutz', '/impressum', '/versionen', '/entwickler', '/ki-hinweise'],
        'asset_paths' => ['/build/'],
        'setting' => 'search_index.enabled',
    ],
];
