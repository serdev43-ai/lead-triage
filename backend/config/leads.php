<?php

return [
    'demo_mode' => (bool) env('DEMO_MODE', false),

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'manager@example.test'),
        'password' => env('ADMIN_PASSWORD', 'demo-password'),
    ],
];
