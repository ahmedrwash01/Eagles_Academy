<?php

declare(strict_types=1);

namespace App\Modules\Forum\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('forum::messages.statuses.'.$this->value);
    }
}
