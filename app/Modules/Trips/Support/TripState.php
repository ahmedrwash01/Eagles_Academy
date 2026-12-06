<?php

declare(strict_types=1);

namespace App\Modules\Trips\Support;

use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;

final class TripState
{
    public const DRAFT = 'draft';

    public const CANCELLED = 'cancelled';

    public const COMPLETED = 'completed';

    public const OPENS_LATER = 'opens_later';

    public const CLOSED = 'closed';

    public const FULL = 'full';

    public const OPEN = 'open';

    public static function derive(Trip $trip, int $activeRegistrations): string
    {
        if ($trip->status === TripStatus::Draft) {
            return self::DRAFT;
        }

        if ($trip->status === TripStatus::Cancelled) {
            return self::CANCELLED;
        }

        if ($trip->starts_on->isBefore(today())) {
            return self::COMPLETED;
        }

        if ($trip->registration_opens_at !== null && $trip->registration_opens_at->isFuture()) {
            return self::OPENS_LATER;
        }

        if ($trip->payment_due_on !== null && $trip->payment_due_on->isBefore(today())) {
            return self::CLOSED;
        }

        if ($activeRegistrations >= $trip->seats_total) {
            return self::FULL;
        }

        return self::OPEN;
    }

    public static function badgeVariant(string $state): string
    {
        return match ($state) {
            self::OPEN => 'success',
            self::OPENS_LATER => 'info',
            self::FULL, self::CLOSED => 'warning',
            self::CANCELLED => 'danger',
            default => 'neutral',
        };
    }
}
