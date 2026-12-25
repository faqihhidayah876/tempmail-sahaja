<?php

return [
    'domain' => env('TEMPMAIL_DOMAIN', 'sahaja-ai.my.id'),
    'public_base_url' => env('TEMPMAIL_PUBLIC_BASE_URL', 'http://localhost:8000'),
    'admin_sender_name' => env('TEMPMAIL_ADMIN_SENDER_NAME', 'SAHAJA Admin'),
    'admin_sender_email' => env('TEMPMAIL_ADMIN_SENDER_EMAIL', 'admin@sahaja-ai.my.id'),
    'lifespans' => [
        '1h' => ['label' => '1 jam', 'minutes' => 60],
        '1d' => ['label' => '1 hari', 'minutes' => 1440],
        '7d' => ['label' => '7 hari', 'minutes' => 10080],
        '30d' => ['label' => '30 hari', 'minutes' => 43200],
        'forever' => ['label' => 'Selamanya', 'minutes' => null],
    ],
    'suite' => [
        'ai' => [
            'url' => env('AI_PROVIDER_URL'),
            'api_key' => env('AI_API_KEY'),
            'auto_label' => filter_var(env('MAIL_AI_AUTO_LABEL', false), FILTER_VALIDATE_BOOLEAN),
        ],
        'cloud_sahaja' => [
            'url' => env('CLOUD_SAHAJA_API_URL'),
            'api_key' => env('CLOUD_SAHAJA_API_KEY'),
        ],
        'telegram' => [
            'bot_token' => env('TELEGRAM_BOT_TOKEN'),
            'webhook_secret' => env('TELEGRAM_TEMPMAIL_WEBHOOK_SECRET', env('TELEGRAM_TEMPMAl_WEBHOOK_SECRET')),
        ],
    ],
];
