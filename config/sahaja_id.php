<?php

return [
    'base_url' => rtrim((string) env('SAHAJA_ID_URL', 'https://auth.sahaja-ai.my.id'), '/'),
    'client_id' => env('SAHAJA_ID_CLIENT_ID'),
    'client_secret' => env('SAHAJA_ID_CLIENT_SECRET'),
    'redirect_uri' => env('SAHAJA_ID_REDIRECT_URI'),
    'scopes' => env('SAHAJA_ID_SCOPES', 'openid profile email'),
    'authorize_url' => rtrim((string) env('SAHAJA_ID_URL', 'https://auth.sahaja-ai.my.id'), '/').'/oauth/authorize',
    'token_url' => rtrim((string) env('SAHAJA_ID_URL', 'https://auth.sahaja-ai.my.id'), '/').'/oauth/token',
    'userinfo_url' => rtrim((string) env('SAHAJA_ID_URL', 'https://auth.sahaja-ai.my.id'), '/').'/api/user',
    'revoke_url' => rtrim((string) env('SAHAJA_ID_URL', 'https://auth.sahaja-ai.my.id'), '/').'/oauth/revoke',
];

