<?php

declare(strict_types=1);

return [
    'foundation' => ['Shared', 'Access', 'Settings', 'Academy'],
    'core' => ['Players', 'Coaches', 'Training', 'Billing'],
    'allowed_cross_module_types' => ['Contracts', 'Events', 'Queries', 'Enums', 'DTOs', 'Support'],
    'allowlist' => [
        // Documented cross-module service/model usages audited in docs/audit-report.md
        'Academy' => ['Tournaments'],
        'Access' => ['Activity'],
        'Activity' => ['Access', 'Settings'],
        'Attendance' => ['Players', 'Training', 'PrivateBookings', 'Notifications', 'Ratings', 'Lineup'],
        'Banners' => ['Billing', 'Content', 'Trips', 'Forum', 'Complaints', 'Players', 'AcademyPages'],
        'Billing' => ['Players', 'Notifications', 'Pos', 'PrivateBookings'],
        'Coaches' => ['Players', 'Training', 'Ratings'],
        'Complaints' => ['Players', 'Content'],
        'Content' => ['Complaints'],
        'Dashboard' => ['Players', 'Billing', 'Finance', 'Training', 'Complaints', 'Coaches'],
        'Finance' => ['Billing', 'Pos', 'Banners'],
        'Forum' => ['Content'],
        'Inventory' => ['Pos'],
        'Lineup' => ['Players', 'Training', 'Coaches'],
        'Notifications' => ['Players', 'Coaches', 'Billing', 'Training', 'Content', 'Complaints', 'Trips', 'Forum', 'Banners', 'AcademyPages', 'Pos', 'PrivateBookings', 'Attendance', 'Ratings', 'Lineup'],
        'Players' => ['Billing', 'Coaches', 'Training', 'Inventory', 'Pos', 'Notifications'],
        'Pos' => ['Billing', 'Players', 'Inventory', 'PrivateBookings', 'Trips', 'Notifications', 'Finance', 'Access'],
        'PrivateBookings' => ['Players', 'Coaches', 'Training', 'Billing', 'Pos'],
        'Ratings' => ['Players', 'Coaches', 'Training', 'Notifications'],
        'Settings' => ['Inventory', 'Notifications', 'Pos', 'Billing'],
        'Tournaments' => ['Training', 'Players', 'Content'],
        'Training' => ['Lineup', 'PrivateBookings'],
        'Trips' => ['Players', 'Billing', 'Pos', 'Content'],
    ],
];
