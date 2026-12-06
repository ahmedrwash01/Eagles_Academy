<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Enums;

enum CoachStatus: string
{
    case OnPitch = 'on_pitch';
    case OffDuty = 'off_duty';
    case OnLeave = 'on_leave';

    public function labelKey(): string
    {
        return "coaches::messages.statuses.{$this->value}";
    }

    public function variant(): string
    {
        return match ($this) {
            self::OnPitch => 'success',
            self::OffDuty => 'neutral',
            self::OnLeave => 'warning',
        };
    }
}
