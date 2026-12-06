<?php

declare(strict_types=1);

return [
    'back_home' => 'Back to Dashboard',
    '403' => ['title' => 'Access Denied', 'message' => 'You do not have permission to access this page.'],
    '404' => ['title' => 'Not Found', 'message' => 'The requested page or record could not be found.'],
    '419' => ['title' => 'Session Expired', 'message' => 'Your session has expired. Please refresh and try again.'],
    '429' => ['title' => 'Too Many Requests', 'message' => 'You have made too many requests. Please wait a moment and try again.'],
    '500' => ['title' => 'Server Error', 'message' => 'An unexpected error occurred. Please try again later.'],
    '503' => ['title' => 'Service Unavailable', 'message' => 'The service is temporarily unavailable for maintenance.'],
];
