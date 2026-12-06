<?php

declare(strict_types=1);

namespace App\Modules\Content\Enums;

enum NewsStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function label(): string
    {
        return __('content::messages.statuses.'.$this->value);
    }
}
