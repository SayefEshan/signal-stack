<?php

return [
    'url' => env('SIGNALSTACK_URL', 'http://localhost:8000'),

    'api_key' => env('SIGNALSTACK_API_KEY', ''),

    'environment' => env('SIGNALSTACK_ENVIRONMENT', env('APP_ENV', 'production')),

    'source' => env('SIGNALSTACK_SOURCE', env('APP_NAME', 'laravel')),

    'level' => env('SIGNALSTACK_LEVEL', 'error'),

    'timeout' => env('SIGNALSTACK_TIMEOUT', 5),

    'batch' => [
        'enabled' => env('SIGNALSTACK_BATCH_ENABLED', false),
        'size' => env('SIGNALSTACK_BATCH_SIZE', 10),
    ],

    'queue' => [
        'enabled' => env('SIGNALSTACK_QUEUE_ENABLED', false),
        'connection' => env('SIGNALSTACK_QUEUE_CONNECTION'),
        'name' => env('SIGNALSTACK_QUEUE_NAME', 'default'),
    ],

    'exception_handler' => env('SIGNALSTACK_EXCEPTION_HANDLER', true),

    'context' => [
        'request_url' => true,
        'user_id' => true,
        'ip' => true,
        'php_version' => true,
        'laravel_version' => true,
        'hostname' => true,
    ],
];
