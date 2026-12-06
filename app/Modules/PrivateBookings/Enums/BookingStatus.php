<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function labelKey(): string
    {
        return "private-bookings::messages.statuses.{$this->value}";
    }

    public function variant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'success',
            self::Cancelled => 'neutral',
        };
    }
}
