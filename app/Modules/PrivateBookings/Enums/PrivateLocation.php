<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Enums;

enum PrivateLocation: string
{
    case InPitch = 'in_pitch';
    case Outside = 'outside';

    public function labelKey(): string
    {
        return "private-bookings::messages.locations.{$this->value}";
    }
}
