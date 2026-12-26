<?php

return [
    'domain' => env('TEMPMAIL_DOMAIN', 'sahaja-ai.my.id'),
    'public_base_url' => env('TEMPMAIL_PUBLIC_BASE_URL') ?: env('APP_URL'),
    'admin_sender_name' => env('TEMPMAIL_ADMIN_SENDER_NAME', 'SAHAJA Admin'),
    'admin_sender_email' => env('TEMPMAIL_ADMIN_SENDER_EMAIL', 'admin@sahaja-ai.my.id'),
    'reserved_local_parts' => [
        'admin',
        'administrator',
        'postmaster',
        'abuse',
        'root',
        'mailer-daemon',
        'noreply',
        'no-reply',
        'support',
        'info',
        'security',
        'contact',
        'faqih',
        'webmaster',
        'hostmaster',
        'billing',
    ],
    'lifespans' => [
        '1h' => ['label' => '1 jam', 'minutes' => 60],
        '1d' => ['label' => '1 hari', 'minutes' => 1440],
        '7d' => ['label' => '7 hari', 'minutes' => 10080],
        '30d' => ['label' => '30 hari', 'minutes' => 43200],
        'forever' => ['label' => 'Selamanya', 'minutes' => null],
    ],
    'outbound' => [
        'worker_send_url' => env('MAIL_WORKER_SEND_URL'),
        'worker_secret' => env('OUTBOUND_WORKER_SECRET'),
        'relay_url' => env('OUTBOUND_RELAY_URL'),
        'relay_key' => env('OUTBOUND_RELAY_KEY'),
    ],
    'internal' => [
        'secret' => env('TEMPMAIL_INTERNAL_SECRET'),
        'store_sender_name' => env('STORE_SENDER_NAME', 'SAHAJA Store Admin'),
        'store_sender_email' => env('STORE_SENDER_EMAIL', 'store@sahaja-ai.my.id'),
    ],
    'suite' => [
        'cloud_sahaja' => [
            'base_url' => rtrim((string) env('CLOUD_SAHAJA_URL', 'https://cloud.sahaja-ai.my.id'), '/'),
            'save_endpoint' => (string) env('CLOUD_SAHAJA_SAVE_ENDPOINT', '/api/integrations/tempmail/save'),
            'internal_secret' => env('CLOUD_SAHAJA_INTERNAL_SECRET'),
            'timeout' => max(30, (int) env('CLOUD_SAHAJA_TIMEOUT', 30)),
        ],
        'telegram' => [
            'bot_token' => env('TELEGRAM_BOT_TOKEN'),
            'webhook_secret' => env('TELEGRAM_TEMPMAIL_WEBHOOK_SECRET', env('TELEGRAM_TEMPMAl_WEBHOOK_SECRET')),
        ],
    ],
];
