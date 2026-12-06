<?php

declare(strict_types=1);

namespace App\Modules\Shared\Enums;

enum RecordedVia: string
{
    case Dashboard = 'dashboard';
    case CoachApp = 'coach_app';

    public function labelKey(): string
    {
        return "attendance::messages.via.{$this->value}";
    }
}
