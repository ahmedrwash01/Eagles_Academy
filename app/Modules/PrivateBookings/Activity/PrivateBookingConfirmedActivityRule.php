<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\PrivateBookings\Events\PrivateBookingConfirmed;

final class PrivateBookingConfirmedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return PrivateBookingConfirmed::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof PrivateBookingConfirmed) {
            return null;
        }

        return new ActivityDraft(
            action: 'private_bookings.confirmed',
            subjectType: 'private_booking',
            subjectId: $event->bookingId,
            params: ['id' => $event->bookingId],
            linkRoute: 'private-bookings.index',
        );
    }
}
