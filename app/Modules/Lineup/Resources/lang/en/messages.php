<?php

declare(strict_types=1);

return [
    'title' => 'Lineup',
    'subtitle' => ':team × :opponent · :date · :time · :competition',
    'no_competition' => 'Friendly',
    'last_edited' => 'Last edited by :name from :via · :ago',
    'via' => [
        'dashboard' => 'dashboard',
        'coach_app' => 'coach app',
    ],
    'statuses' => [
        'none' => 'Not set',
        'draft' => 'Draft',
        'published' => 'Published',
    ],
    'locked_banner' => 'This fixture has already started or been cancelled — lineup editing is locked.',
    'empty_title' => 'No upcoming fixtures',
    'empty_description' => 'Schedule a match first to build its starting eleven and bench.',
    'add_match_link' => 'Add a match in schedule',
    'attack_direction' => 'Attack direction',
    'bench_title' => 'Bench',
    'bench_empty' => 'No players on the bench.',
    'swap' => 'Swap',
    'selected' => 'Selected',
    'unavailable_title' => 'Unavailable',
    'unavailable_reasons' => [
        'injured' => 'Injured',
        'suspended' => 'Subscription suspended',
        'frozen' => 'Subscription frozen',
    ],
    'clear_injury' => 'Clear injury',
    'info_title' => 'Editing & Publishing',
    'info_body' => 'The team coach can edit this lineup from the coach app, or management can edit it here. Publishing notifies players and guardians.',
    'save_draft' => 'Save as draft',
    'publish' => 'Publish in app',
    'confirm_unpublish_title' => 'Save published lineup as draft?',
    'confirm_unpublish_body' => 'This lineup is currently published. Saving as draft hides it from players and guardians.',
    'draft_saved_toast' => 'Lineup saved as draft.',
    'published_toast' => 'Lineup published in app.',
    'errors' => [
        'locked' => 'Editing is locked once the fixture has started or been cancelled.',
        'stale_version' => 'Lineup was changed by :name from :via, please reload.',
    ],
    'validation' => [
        'publish_requires_eleven' => 'Publishing requires exactly eleven starting players.',
        'duplicate_players' => 'Players cannot appear more than once in the lineup.',
        'ineligible_player' => 'One or more selected players are not eligible for this team.',
    ],
];
