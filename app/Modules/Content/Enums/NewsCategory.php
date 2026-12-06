<?php

declare(strict_types=1);

namespace App\Modules\Content\Enums;

enum NewsCategory: string
{
    case Training = 'training';
    case Matches = 'matches';
    case Trips = 'trips';
    case Academy = 'academy';
    case Events = 'events';

    public function label(): string
    {
        return __('content::messages.categories.'.$this->value);
    }
}
