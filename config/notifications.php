<?php

declare(strict_types=1);

return [
    'driver' => env('NOTIFICATIONS_PUSH_DRIVER', env('APP_ENV') === 'production' ? 'fcm' : 'log'),

    'fcm' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'project_id' => env('FIREBASE_PROJECT_ID'),
    ],

    'chunk_size' => 500,

    'manual_throttle_per_minute' => 10,

    'large_audience_threshold' => 100,
];
