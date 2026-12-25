<?php

return [
    'demo_mode' => (bool) env('DEMO_MODE', false),

    // How long the "Postpone" button hides a lead before the manager is alerted again.
    'snooze_minutes' => (int) env('SNOOZE_MINUTES', 60),

    'llm' => [
        'driver' => env('LLM_DRIVER', 'mock'),
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        // Three attempts must fit into the worker timeout (150 s).
        'timeout' => 45,
    ],

    // Languages with a translated auto-reply (lang/*/ack.php).
    'reply_languages' => ['en', 'uk', 'ru', 'de', 'pl'],

    // Language of Telegram alerts and buttons for the manager: en, uk or ru.
    'manager_locale' => env('MANAGER_LOCALE', 'en'),

    // Used for times shown to the manager. The database is always in UTC.
    'timezone' => env('MANAGER_TIMEZONE', 'Europe/Kyiv'),

    'imap' => [
        'host' => env('IMAP_HOST'),
        'port' => (int) env('IMAP_PORT', 993),
        'encryption' => env('IMAP_ENCRYPTION') ?: false,
        'username' => env('IMAP_USERNAME'),
        'password' => env('IMAP_PASSWORD'),
        'interval' => (int) env('IMAP_POLL_SECONDS', 10),
    ],

    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'manager_chat_id' => env('TELEGRAM_MANAGER_CHAT_ID'),
        'mode' => env('TELEGRAM_MODE', 'polling'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'manager@example.test'),
        'password' => env('ADMIN_PASSWORD', 'demo-password'),
    ],
];
