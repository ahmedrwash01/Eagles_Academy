<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Support;

use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class BookingRules
{
    public static function consumed(PrivateBooking $booking, ?CarbonInterface $now = null): int
    {
        $ref = CarbonImmutable::instance($now ?? now());

        return $booking->sessions
            ->filter(static fn (TrainingSession $s): bool => $s->cancelled_at === null && $s->ends_at->lte($ref))
            ->count();
    }

    public static function remaining(PrivateBooking $booking, ?CarbonInterface $now = null): int
    {
        return max(0, $booking->sessions_total - self::consumed($booking, $now));
    }

    public static function scheduled(PrivateBooking $booking): int
    {
        return $booking->sessions
            ->filter(static fn (TrainingSession $s): bool => $s->cancelled_at === null)
            ->count();
    }

    public static function unscheduled(PrivateBooking $booking): int
    {
        return max(0, $booking->sessions_total - self::scheduled($booking));
    }

    public static function isActivePackage(PrivateBooking $booking, ?CarbonInterface $now = null): bool
    {
        return $booking->status === BookingStatus::Confirmed
            && self::remaining($booking, $now) > 0;
    }
}
