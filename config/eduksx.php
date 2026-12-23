<?php

/*
| Einstellungen von eduksx/core für dieses Modul. Was hier fehlt, gilt nach vendor/eduksx/core/config/eduksx.php.
*/
return [
    'module' => 'flow',

    'version' => env('EDUKSX_VERSION'),

    'manifest' => [
        'name' => 'EduKSX-Flow',
        'operation_mode' => 'isolated',
        'api_versions' => ['v1'],
        'scopes_offered' => [],
        'scopes_required' => [],
        'roles' => [],
        'events_emitted' => [],
        'events_consumed' => [],
        'classification' => 'confidential',
        'standards' => ['db' => '1.5', 'api' => '1.1.1'],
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
            'administration.access' => ['scope_action' => 'admin', 'label' => 'Administration öffnen'],
            'users.manage' => ['scope_action' => 'admin', 'label' => 'Konten, Rollen und Funktionen verwalten'],
            'settings.write' => ['scope_action' => 'admin', 'label' => 'Einstellungen ändern'],
            'persons.read_sensitive' => ['scope_action' => 'read', 'label' => 'Auskunft: Abläufe zu einer Person zusammenstellen', 'class' => 'privileged', 'sensitive' => true],
        ],
        'roles' => [
            'reader' => ['runs.read', 'templates.read', 'logs.read'],
            'editor' => ['reader', 'runs.write', 'templates.write', 'catalogs.write'],
            'admin' => ['editor', 'administration.access', 'users.manage', 'settings.write', 'persons.read_sensitive'],
        ],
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
