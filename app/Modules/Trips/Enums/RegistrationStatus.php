<?php

declare(strict_types=1);

namespace App\Modules\Trips\Enums;

enum RegistrationStatus: string
{
    case Registered = 'registered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('trips::messages.registration_statuses.'.$this->value);
    }
}
