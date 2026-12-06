<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Enums;

enum BookingFocus: string
{
    case General = 'general';
    case Goalkeepers = 'goalkeepers';

    public function labelKey(): string
    {
        return "private-bookings::messages.focuses.{$this->value}";
    }
}
