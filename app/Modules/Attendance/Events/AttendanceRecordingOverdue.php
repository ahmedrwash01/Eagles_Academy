<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class AttendanceRecordingOverdue
{
    use Dispatchable;

    public function __construct(
        public readonly string $attendableType,
        public readonly int $attendableId,
        public readonly ?int $coachId,
    ) {}
}
