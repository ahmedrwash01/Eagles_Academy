<?php

declare(strict_types=1);

namespace App\Modules\Trips\Enums;

enum RegistrationSource: string
{
    case App = 'app';
    case Pos = 'pos';
    case Manual = 'manual';

    public function label(): string
    {
        return __('trips::messages.sources.'.$this->value);
    }
}
