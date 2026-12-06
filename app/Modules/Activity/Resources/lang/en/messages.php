<?php

declare(strict_types=1);

return [
    'actions' => [
        'pos' => [
            'invoice_paid' => 'Completed POS invoice :number (:total EGP)',
            'invoice_returned' => 'Returned POS invoice :number (:total EGP)',
            'shift_closed' => 'Closed POS shift #:id (difference: :difference EGP)',
        ],
        'players' => [
            'activated' => 'Activated player :name',
            'rejected' => 'Rejected registration for :name',
            'suspended' => 'Suspended player :name',
            'reactivated' => 'Reactivated player :name',
        ],
        'billing' => [
            'payment_confirmed' => 'Confirmed manual payment of :amount EGP for :player',
            'subscription_frozen' => 'Froze subscription for :player until :ends_on',
        ],
        'complaints' => [
            'replied' => 'Replied to complaint :reference',
        ],
        'content' => [
            'news_published' => 'Published post #:id (:category)',
        ],
        'lineup' => [
            'published' => 'Published lineup for fixture #:id',
        ],
        'private_bookings' => [
            'confirmed' => 'Confirmed private booking #:id',
        ],
        'trips' => [
            'cancelled' => 'Cancelled trip #:id',
        ],
        'access' => [
            'user_created' => 'Created user account: :name',
            'user_pages_changed' => 'Updated permissions for :name',
            'user_suspended' => 'Suspended user account: :name',
            'user_reactivated' => 'Reactivated user account: :name',
            'user_password_reset' => 'Reset password for :name',
        ],
        'settings' => [
            'updated' => 'Updated system settings (:count item(s))',
        ],
    ],
];
