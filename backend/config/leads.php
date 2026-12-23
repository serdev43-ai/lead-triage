<?php

return [
    'demo_mode' => (bool) env('DEMO_MODE', false),

    // How long the "Postpone" button hides a lead before the manager is alerted again.
    'snooze_minutes' => (int) env('SNOOZE_MINUTES', 60),

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'manager@example.test'),
        'password' => env('ADMIN_PASSWORD', 'demo-password'),
    ],
];
