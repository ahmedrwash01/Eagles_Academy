<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Support;

final class AttendanceRules
{
    public static function rate(int $present, int $excused, int $absent): ?float
    {
        $total = $present + $excused + $absent;

        if ($total === 0) {
            return null;
        }

        return round(($present / $total) * 100, 1);
    }

    public static function absences(int $excused, int $absent): int
    {
        return $excused + $absent;
    }
}
