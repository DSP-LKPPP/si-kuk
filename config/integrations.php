<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Assessment Session API Demo
    |--------------------------------------------------------------------------
    |
    | These values only configure the local simulation. Keep real provider
    | credentials in environment/configuration, never in integration tables.
    |
    */
    'assessment_sessions' => [
        'demo' => [
            'base_url' => env('LKPP_EXAM_DEMO_BASE_URL', env('LKPP_EXAM_BASE_URL', env('APP_URL'))),
            'endpoint' => env('LKPP_EXAM_DEMO_ENDPOINT', '/api/demo/assessment-sessions'),
            'token' => env('LKPP_EXAM_DEMO_TOKEN', env('LKPP_EXAM_MOCK_TOKEN')),
            'connect_timeout' => (int) env('ASSESSMENT_SESSIONS_API_CONNECT_TIMEOUT', 3),
            'timeout' => (int) env('ASSESSMENT_SESSIONS_API_TIMEOUT', 10),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Metabase
    |--------------------------------------------------------------------------
    |
    | The SQL lives in a saved question inside Metabase. The application only
    | runs that question by its ID and never sends SQL of its own.
    |
    */
    'metabase' => [
        'base_url' => env('METABASE_URL'),
        'api_key' => env('METABASE_API_KEY'),
        'supervisor_card_id' => env('METABASE_SUPERVISOR_CARD_ID'),
        'schedule_card_id' => env('METABASE_SCHEDULE_CARD_ID'),
        'schedule_participants_card_id' => env('METABASE_SCHEDULE_PARTICIPANTS_CARD_ID'),
        'proctors_card_id' => env('METABASE_PROCTORS_CARD_ID'),
        // The LKPP server omits its intermediate certificate, so PHP needs it from this bundle.
        'ca_bundle' => env('METABASE_CA_BUNDLE', app_path('Integrations/Metabase/Certificates/lkpp-ca-chain.pem')),
        'connect_timeout' => (int) env('METABASE_CONNECT_TIMEOUT', 15),
        'timeout' => (int) env('METABASE_TIMEOUT', 30),
        // Off: schedules are only pulled with the buttons. On: upcoming schedules are pulled every hour.
        'auto_sync' => (bool) env('METABASE_AUTO_SYNC', false),
    ],
];
