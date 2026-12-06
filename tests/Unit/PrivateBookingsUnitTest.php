<?php

declare(strict_types=1);

use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Support\BookingRules;
use App\Modules\Shared\Support\WhatsAppLink;
use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

test('BookingRules calculates consumed, remaining, scheduled, unscheduled, and active status', function (): void {
    $now = CarbonImmutable::parse('2026-12-01 12:00:00');
    $booking = new PrivateBooking([
        'status' => BookingStatus::Confirmed,
        'sessions_total' => 8,
    ]);

    $past = new TrainingSession(['ends_at' => $now->subDay(), 'cancelled_at' => null]);
    $future = new TrainingSession(['ends_at' => $now->addDay(), 'cancelled_at' => null]);
    $cancelled = new TrainingSession(['ends_at' => $now->subDays(2), 'cancelled_at' => $now->subDays(3)]);
    $booking->setRelation('sessions', collect([$past, $future, $cancelled]));

    expect(BookingRules::consumed($booking, $now))->toBe(1)
        ->and(BookingRules::remaining($booking, $now))->toBe(7)
        ->and(BookingRules::scheduled($booking))->toBe(2)
        ->and(BookingRules::unscheduled($booking))->toBe(6)
        ->and(BookingRules::isActivePackage($booking, $now))->toBeTrue();

    $pending = new PrivateBooking(['status' => BookingStatus::Pending, 'sessions_total' => 4]);
    $pending->setRelation('sessions', collect());
    expect(BookingRules::isActivePackage($pending, $now))->toBeFalse();
});

test('WhatsAppLink normalizes Egyptian phone numbers', function (): void {
    expect(WhatsAppLink::url('01012345678'))->toBe('https://wa.me/201012345678')
        ->and(WhatsAppLink::url('+20 101 234 5678'))->toBe('https://wa.me/201012345678')
        ->and(WhatsAppLink::url('201012345678'))->toBe('https://wa.me/201012345678')
        ->and(WhatsAppLink::url('01012345678', 'Hello'))->toBe('https://wa.me/201012345678?text=Hello');
});
