<?php

declare(strict_types=1);

return [
    'subscription_due' => [
        'title' => 'Subscription due reminder',
        'description' => 'Before and on due date — to guardian',
        'body_before' => ':player subscription (:amount EGP) is due on :date.',
        'body_today' => ':player subscription (:amount EGP) is due today (:date).',
        'body' => ':player subscription (:amount EGP) is due on :date.',
    ],
    'payment_late' => [
        'title' => 'Payment delay',
        'description' => 'Periodic reminder for late subscriptions — to guardian',
        'body' => 'Please settle :player overdue subscription of :amount EGP (due :date).',
    ],
    'training_reminder' => [
        'title' => 'Training reminder',
        'description' => 'Before kickoff — to team or player and guardian',
        'body' => 'Reminder: :team session starts at :date.',
    ],
    'absence' => [
        'title' => 'Absence registration',
        'description' => 'When marked absent — to guardian',
        'body_absent' => ':player was marked absent from training.',
        'body_excused' => ':player was marked excused absent from training.',
        'body' => ':player was marked absent from training.',
    ],
    'rating' => [
        'title' => 'New technical rating',
        'description' => 'When monthly rating is published — to player and guardian',
        'body' => 'A new technical rating has been published for :player.',
    ],
    'lineup' => [
        'title' => 'Lineup published',
        'description' => 'When match lineup is published — to squad and guardians',
        'body' => 'The :team lineup for :opponent on :date has been published.',
    ],
    'activation' => [
        'title' => 'Account activation',
        'description' => 'When player account is activated — to guardian',
        'body' => ':player account has been activated at Eagles Academy.',
    ],
    'receipt' => [
        'title' => 'Payment receipt',
        'description' => 'When payment is confirmed — to guardian',
        'body' => 'Payment of :amount EGP received successfully (Ref: :reference).',
    ],
    'trip_open' => [
        'title' => 'Trip registration opens',
        'description' => 'When trip registration opens — to parents and players',
        'body' => 'Registration is now open for :trip on :date (:amount EGP).',
    ],
    'complaint_reply' => [
        'title' => 'Complaint reply',
        'description' => 'When staff replies to a complaint — to guardian',
        'body' => 'Your ticket :reference has received a reply from Eagles Academy.',
    ],
    'player_rejected' => ['title' => 'Registration update', 'description' => 'When registration is rejected', 'body' => 'Registration for :player could not be approved at this time.'],
    'player_suspended' => ['title' => 'Account suspended', 'description' => 'When player is suspended', 'body' => ':player account has been temporarily suspended.'],
    'player_reactivated' => ['title' => 'Account reactivated', 'description' => 'When player is reactivated', 'body' => ':player account has been reactivated.'],
    'health_certificate_update' => ['title' => 'Health certificate update', 'description' => 'Request health certificate update', 'body' => 'Please update the health certificate for :player.'],
    'subscription_frozen' => ['title' => 'Subscription frozen', 'description' => 'When subscription is frozen', 'body' => ':player subscription has been frozen until :date.'],
    'subscription_unfrozen' => ['title' => 'Subscription unfrozen', 'description' => 'When freeze ends', 'body' => ':player subscription is active again.'],
    'schedule_changed' => [
        'title' => 'Schedule update',
        'description' => 'When a session or match changes',
        'body_rescheduled' => ':team session rescheduled to :date.',
        'body_cancelled' => ':team session on :date has been cancelled.',
        'body' => ':team schedule updated for :date.',
    ],
    'booking_confirmed' => ['title' => 'Private training confirmed', 'description' => 'When booking is confirmed', 'body' => 'Private training for :player with Coach :coach is confirmed.'],
    'booking_coach_changed' => ['title' => 'Private coach changed', 'description' => 'When coach changes', 'body' => 'Coach :coach is now assigned to :player private training.'],
    'booking_cancelled' => ['title' => 'Private training cancelled', 'description' => 'When booking is cancelled', 'body' => 'Private training booking for :player has been cancelled.'],
    'news_published' => ['title' => 'New announcement', 'description' => 'When news post notifies', 'body' => 'News: :title'],
    'forum_event_published' => ['title' => 'New forum event', 'description' => 'When forum event publishes', 'body' => ':title on :date'],
    'trip_cancelled' => ['title' => 'Trip cancelled', 'description' => 'When trip is cancelled', 'body' => ':trip has been cancelled.'],
    'attendance_overdue' => ['title' => 'Attendance overdue', 'description' => 'Reminder to coach', 'body' => 'Please record attendance, Coach :coach.'],
    'rating_reminder' => ['title' => 'Monthly rating reminder', 'description' => 'Reminder to coach', 'body' => 'Please complete ratings for :period, Coach :coach.'],
    'payment_expired' => ['title' => 'Payment expired', 'description' => 'When a pending payment expires — to guardian', 'body' => 'Payment of :amount EGP for :player has expired.'],
    'payment_proof_rejected' => ['title' => 'Payment proof rejected', 'description' => 'When uploaded receipt is rejected — to guardian', 'body' => 'The uploaded payment proof for :player was rejected; please re-upload.'],
    'proof_review_overdue' => ['title' => 'Overdue proof reviews', 'description' => 'Alert to staff when payment proofs await review', 'body' => 'There are :count payment proofs awaiting review.'],
];
