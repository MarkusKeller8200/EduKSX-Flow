<?php

return [
    /*
    | Organisation (Mandant) dieser Instanz: UUID aus EduKSX-Ident; leer = fester Entwicklungswert (nur ausserhalb Produktion).
    */
    'organization_id' => env('EDUKSX_ORGANIZATION_ID') ?: '01937a00-0000-7000-8000-00000000f10e',

    /*
    | Aufrufe an andere Module: «manual» (Vorgabe in Produktion) merkt den Aufruf vor, die Rückmeldung erfasst eine Person
    | oder das Modul; «simulated» erzeugt erfundene Ergebnisse und ist in Produktion gesperrt.
    */
    'gateway' => env('FLOW_GATEWAY', env('APP_ENV') === 'production' ? 'manual' : 'simulated'),

    /*
    | Simulation (Testtag, Ereignisse von Hand auslösen, Module als «nicht erreichbar» schalten): nie in Produktion.
    */
    'simulation' => (bool) env('FLOW_SIMULATION', env('APP_ENV') !== 'production'),

    /*
    | Ereignisse an andere Module: Empfänger als «modul=https://…/api/v1/platform-events», mit Komma getrennt, und der
    | gemeinsame Schlüssel zum Signieren (mindestens 32 Zeichen). Leer = es geht nichts hinaus.
    */
    'events' => [
        'targets' => env('FLOW_EVENT_TARGETS', ''),
        'key' => env('FLOW_EVENT_KEY', ''),
    ],

    'step_up_minutes' => 10,

    'footer' => [
        'repository' => env('FLOW_REPOSITORY_URL', 'https://github.com/MarkusKeller8200/EduKSX-Flow'),
        'build' => env('APP_BUILD', ''),
        'stage' => env('APP_STUFE', 'dev'),
    ],
];
