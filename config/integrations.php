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
];
