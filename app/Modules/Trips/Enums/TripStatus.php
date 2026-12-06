<?php

declare(strict_types=1);

namespace App\Modules\Trips\Enums;

enum TripStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('trips::messages.statuses.'.$this->value);
    }
}
