<?php

declare(strict_types=1);

namespace App\Modules\Attendance\DTOs;

use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Shared\Enums\RecordedVia;

final readonly class AttendanceInput
{
    /**
     * @param  array<int, AttendanceStatus>  $statuses
     */
    public function __construct(
        public AttendanceEntryRef $entry,
        public int $recordedBy,
        public RecordedVia $recordedVia,
        public array $statuses,
        public ?int $expectedVersion = null,
    ) {}
}
