<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Enums;

enum ComplaintType: string
{
    case Complaint = 'complaint';
    case Suggestion = 'suggestion';

    public function label(): string
    {
        return __('complaints::messages.types.'.$this->value);
    }
}
