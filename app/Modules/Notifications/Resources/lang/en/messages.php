<?php

declare(strict_types=1);

return [
    'page_title' => 'Notifications',
    'page_subtitle' => 'Send manual or scheduled notifications and manage automatic rules',
    'send_card' => 'Send notification',
    'automatic_card' => 'Automatic notifications',
    'more_automatic' => 'More automatic notifications',
    'log_card' => 'Notification log',
    'types' => [
        'general' => 'General', 'payment' => 'Payment', 'training' => 'Training', 'attendance' => 'Attendance',
        'rating' => 'Rating', 'lineup' => 'Lineup', 'account' => 'Account', 'trip' => 'Trip',
        'news' => 'News', 'complaint' => 'Complaint', 'schedule' => 'Schedule', 'booking' => 'Private booking',
    ],
    'statuses' => [
        'scheduled' => 'Scheduled', 'queued' => 'Queued', 'sending' => 'Sending',
        'sent' => 'Sent', 'cancelled' => 'Cancelled', 'failed' => 'Failed',
    ],
    'audiences' => [
        'all' => 'All', 'parents' => 'Parents', 'players' => 'Players', 'coaches' => 'Coaches',
        'team' => 'Specific team', 'players_list' => 'Specific players', 'late_payers' => 'Late payers',
    ],
    'audience_labels' => [
        'all' => 'Everyone - :count users',
        'parents' => 'Parents - :count',
        'players' => 'Players - :count',
        'coaches' => 'Coaches - :count',
        'team' => 'Players and parents of :team - :count users',
        'players_list' => 'Selected players - :count',
        'late_payers' => 'Late payers - :count',
    ],
    'fields' => [
        'who_receives' => 'Who receives?',
        'will_reach' => 'Will reach: :label',
        'team' => 'Team',
        'players' => 'Select players',
        'type' => 'Type (decides the app icon)',
        'title_ar' => 'Title (Arabic)',
        'title_en' => 'Title (English)',
        'body_ar' => 'Message (Arabic)',
        'body_en' => 'Message (English)',
        'send_now' => 'Now',
        'scheduled' => 'Scheduled',
        'scheduled_at' => 'Send date & time',
        'search_placeholder' => 'Search by title...',
    ],
    'actions' => [
        'send' => 'Send notification',
        'confirm_large' => 'This notification will reach :count recipients. Continue?',
        'edit_text' => 'Edit text',
        'save_template' => 'Save text',
        'reset_default' => 'Reset to default',
        'cancel_scheduled' => 'Cancel scheduled',
        'retry_failed' => 'Retry failed pushes',
        'back' => 'Back',
        'filter' => 'Filter',
    ],
    'log' => [
        'title' => 'Notification', 'audience' => 'Audience', 'by' => 'By', 'time' => 'Time',
        'read_rate' => 'Read rate', 'status' => 'Status', 'automatic' => 'Automatic',
        'empty' => 'No notifications logged yet.',
        'recipients' => 'Recipients', 'delivered' => 'Delivered', 'read' => 'Read',
        'failed' => 'Push failed', 'skipped' => 'Skipped',
    ],
    'errors' => [
        'unknown_placeholders' => 'Unknown placeholders: :placeholders',
        'only_scheduled_cancellable' => 'Only scheduled notifications can be cancelled.',
    ],
    'flash' => [
        'sent' => 'Notification queued successfully.',
        'cancelled' => 'Scheduled notification cancelled.',
        'retried' => 'Failed pushes queued for retry.',
        'rule_updated' => 'Automatic rule updated.',
        'template_saved' => 'Notification template saved.',
        'template_reset' => 'Default template restored.',
    ],
];
