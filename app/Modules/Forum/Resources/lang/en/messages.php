<?php

declare(strict_types=1);

return [
    'tabs' => [
        'forum' => 'Forum',
    ],
    'statuses' => [
        'draft' => 'Draft',
        'published' => 'Published',
        'cancelled' => 'Cancelled',
    ],
    'filters' => [
        'upcoming' => 'Upcoming',
        'past' => 'Past',
        'draft' => 'Draft',
        'cancelled' => 'Cancelled',
        'search_placeholder' => 'Search by title or location...',
        'search' => 'Search',
    ],
    'actions' => [
        'new_event' => 'New event',
        'save_draft' => 'Save as draft',
        'publish' => 'Publish now',
        'unpublish' => 'Unpublish',
        'cancel_event' => 'Cancel event',
        'delete' => 'Delete',
    ],
    'fields' => [
        'ar_tab' => 'Arabic',
        'en_tab' => 'English',
        'title_ar' => 'Title (Arabic)',
        'title_en' => 'Title (English)',
        'description_ar' => 'Description (Arabic)',
        'description_en' => 'Description (English)',
        'location_ar' => 'Location (Arabic)',
        'location_en' => 'Location (English)',
        'starts_at' => 'Starts at',
        'ends_at' => 'Ends at',
        'cover_image' => 'Cover image',
        'notify_on_publish' => 'Notify on publish',
    ],
    'meta' => [
        'empty' => 'No forum events match the current filter.',
    ],
    'flash' => [
        'saved' => 'Event saved successfully.',
        'unpublished' => 'Event moved to draft.',
        'cancelled' => 'Event cancelled.',
        'deleted' => 'Event deleted successfully.',
    ],
];
