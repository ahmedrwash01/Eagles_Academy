<?php

declare(strict_types=1);

return [
    'tabs' => [
        'complaints' => 'Complaints & Suggestions',
    ],
    'types' => [
        'complaint' => 'Complaint',
        'suggestion' => 'Suggestion',
    ],
    'sources' => [
        'app' => 'App',
        'dashboard' => 'Dashboard',
    ],
    'statuses' => [
        'new' => 'New',
        'in_progress' => 'In progress',
        'resolved' => 'Resolved',
        'all' => 'All',
    ],
    'actions' => [
        'log_complaint' => 'Log complaint / suggestion',
        'manage_categories' => 'Manage categories',
        'send_reply' => 'Send reply',
        'update_status' => 'Update status',
        'whatsapp' => 'WhatsApp guardian',
        'add_category' => 'Add category',
        'save' => 'Save',
        'archive' => 'Archive',
        'restore' => 'Restore',
        'close' => 'Close',
        'search' => 'Search',
    ],
    'filters' => [
        'all_types' => 'All types',
        'all_categories' => 'All categories',
        'search_placeholder' => 'Reference, subject, guardian name or phone...',
    ],
    'fields' => [
        'type' => 'Type',
        'category' => 'Category',
        'guardian' => 'Guardian (optional)',
        'guardian_search' => 'Search by name or phone...',
        'player' => 'Player (optional)',
        'subject' => 'Subject',
        'body' => 'Details',
        'reply_body' => 'Reply message',
        'reply_status' => 'Status after reply',
        'name_ar' => 'Name (Arabic)',
        'name_en' => 'Name (English)',
        'sort_order' => 'Order',
    ],
    'meta' => [
        'reference' => 'Reference',
        'replies' => 'Replies',
        'no_replies' => 'No replies yet.',
        'select_prompt' => 'Select a complaint or suggestion from the list to view details and reply.',
        'empty' => 'No matching complaints or suggestions found.',
        'archived' => 'Archived',
        'no_guardian' => 'No linked guardian',
    ],
    'whatsapp_intro' => 'Hello, regarding your ticket :reference at Eagles Academy:',
    'flash' => [
        'created' => 'Complaint logged successfully.',
        'replied' => 'Reply sent successfully.',
        'status_updated' => 'Status updated.',
        'category_saved' => 'Category saved successfully.',
        'category_updated' => 'Category status updated.',
    ],
];
