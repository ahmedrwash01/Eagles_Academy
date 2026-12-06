<?php

declare(strict_types=1);

return [
    'page_title' => 'Content & Complaints',
    'page_subtitle' => 'Manage academy news posts, complaints, and suggestions',
    'open_academy_pages' => 'Academy Pages',
    'tabs' => [
        'news' => 'News',
    ],
    'categories' => [
        'training' => 'Training',
        'matches' => 'Matches',
        'trips' => 'Trips',
        'academy' => 'Academy',
        'events' => 'Events',
    ],
    'statuses' => [
        'all' => 'All',
        'published' => 'Published',
        'scheduled' => 'Scheduled',
        'draft' => 'Draft',
    ],
    'actions' => [
        'new_post' => 'New post',
        'edit' => 'Edit',
        'save' => 'Save post',
        'publish_now' => 'Publish now',
        'unpublish' => 'Unpublish',
        'delete' => 'Delete',
        'cancel' => 'Cancel',
        'confirm_delete' => 'Confirm delete',
        'remove_image' => 'Remove image',
    ],
    'filters' => [
        'all_categories' => 'All categories',
        'search_placeholder' => 'Search by post title...',
        'search' => 'Search',
        'reset' => 'Reset',
    ],
    'fields' => [
        'title_ar' => 'Title (Arabic)',
        'title_en' => 'Title (English - optional)',
        'body_ar' => 'Body (Arabic)',
        'body_en' => 'Body (English - optional)',
        'category' => 'Category',
        'status' => 'Status',
        'published_at' => 'Publish date & time',
        'image' => 'Cover image (JPG, PNG, WEBP up to 3 MB)',
        'notify_on_publish' => 'Notify guardians on publish',
        'en_hint' => 'If providing English translation, both English title and body are required.',
    ],
    'meta' => [
        'views' => ':count views',
        'notified' => 'Notified',
        'delete_confirm' => 'Are you sure you want to delete ":title"?',
        'empty' => 'No news posts match the current filters.',
    ],
    'flash' => [
        'news_saved' => 'News post saved successfully.',
        'news_unpublished' => 'News post moved to draft.',
        'news_deleted' => 'News post deleted successfully.',
    ],
];
