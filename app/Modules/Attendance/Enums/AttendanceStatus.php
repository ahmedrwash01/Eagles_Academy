<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Excused = 'excused';
    case Absent = 'absent';

    public function labelKey(): string
    {
        return "attendance::messages.statuses.{$this->value}";
    }

    public function variant(): string
    {
        return match ($this) {
            self::Present => 'success',
            self::Excused => 'warning',
            self::Absent => 'red',
        };
    }
}
