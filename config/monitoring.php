<?php

$applicationHost = parse_url((string) env('APP_URL', ''), PHP_URL_HOST);

return [
    'server_identity' => env('SERVER_IDENTITY', $applicationHost ?: 'unconfigured-server'),

    'failure_email' => [
        'enabled' => env('FAILURE_EMAIL_ENABLED', false),
        'to' => env('FAILURE_EMAIL_TO'),
    ],
];
