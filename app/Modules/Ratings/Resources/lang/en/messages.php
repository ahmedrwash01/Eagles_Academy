<?php

declare(strict_types=1);

return [
    'edit_title' => 'Rate :name — :period',
    'saved_toast' => 'Player rating saved.',
    'published_toast' => 'Rating published to guardian.',
    'published_all_toast' => 'All draft ratings for this month have been published.',
    'reminder_queued' => 'Rating reminder queued for the coach.',
    'metrics' => [
        'pending_ratings' => 'Pending ratings',
    ],
    'progress' => [
        'title' => 'Monthly rating by coach',
        'remind' => 'Remind',
        'view' => 'View',
        'empty' => 'No coaches with active players.',
    ],
    'criteria' => [
        'title' => 'Rating criteria',
        'new' => '+ New criterion',
        'edit' => 'Edit',
        'archive' => 'Archive',
        'range' => ':min – :max',
        'name_ar' => 'Name (Arabic)',
        'name_en' => 'Name (English)',
        'min_score' => 'Min score',
        'max_score' => 'Max score',
        'created' => 'Rating criterion added.',
        'updated' => 'Rating criterion updated.',
        'archived' => 'Rating criterion archived.',
        'cycle_label' => 'Cycle: monthly (due day :day)',
        'visibility_immediate' => 'Guardian visibility: published immediately',
        'visibility_manual' => 'Guardian visibility: manual publish required',
        'note_shown' => 'Coach note: visible to guardian',
        'note_hidden' => 'Coach note: hidden from guardian',
    ],
    'table' => [
        'title' => 'Player ratings',
        'all_teams' => 'All teams',
        'publish_all' => 'Publish all drafts',
        'publish' => 'Publish',
        'rate_edit' => 'Rate / Edit',
        'player' => 'Player',
        'average' => 'Average',
        'note' => 'Coach note',
        'status' => 'Status',
        'empty' => 'No matching active players.',
    ],
    'statuses' => [
        'visible' => 'Visible to guardian',
        'draft' => 'Not published',
        'not_rated' => 'Not rated yet',
    ],
    'fields' => [
        'note' => 'Coach note',
        'save' => 'Save rating',
    ],
    'errors' => [
        'reminder_cooldown' => 'A reminder was already sent to this coach within the last 24 hours.',
    ],
];
