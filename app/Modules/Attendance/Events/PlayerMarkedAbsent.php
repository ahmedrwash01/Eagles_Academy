<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Events;

use App\Modules\Attendance\Enums\AttendanceStatus;
use Illuminate\Foundation\Events\Dispatchable;

final class PlayerMarkedAbsent
{
    use Dispatchable;

    public function __construct(
        public readonly int $playerId,
        public readonly string $attendableType,
        public readonly int $attendableId,
        public readonly AttendanceStatus $status,
    ) {}
}
