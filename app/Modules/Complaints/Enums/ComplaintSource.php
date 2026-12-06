<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Enums;

enum ComplaintSource: string
{
    case App = 'app';
    case Dashboard = 'dashboard';

    public function label(): string
    {
        return __('complaints::messages.sources.'.$this->value);
    }
}
