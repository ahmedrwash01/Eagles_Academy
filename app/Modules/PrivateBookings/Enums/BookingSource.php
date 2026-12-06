<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Enums;

enum BookingSource: string
{
    case App = 'app';
    case Pos = 'pos';
    case Manual = 'manual';

    public function labelKey(): string
    {
        return "private-bookings::messages.sources.{$this->value}";
    }
}
