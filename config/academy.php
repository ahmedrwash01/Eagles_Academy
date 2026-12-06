<?php

declare(strict_types=1);

return [
    'supported_locales' => ['ar', 'en'],
    'logo_path' => 'images/logo.png',
    'seed_owner_password' => env('SEED_OWNER_PASSWORD'),
    'auth' => [
        'max_attempts' => 5,
        'decay_seconds' => 60,
    ],
];
