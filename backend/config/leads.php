<?php

return [
    'demo_mode' => (bool) env('DEMO_MODE', false),

    // How long the "Postpone" button hides a lead before the manager is alerted again.
    'snooze_minutes' => (int) env('SNOOZE_MINUTES', 60),

    'llm' => [
        'driver' => env('LLM_DRIVER', 'mock'),
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-6'),
        // Three attempts must fit into the worker timeout (150 s).
        'timeout' => 45,
    ],

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'manager@example.test'),
        'password' => env('ADMIN_PASSWORD', 'demo-password'),
    ],
];
