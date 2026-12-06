<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Queries;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Support\AttendanceRules;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class AttendanceSummary
{
    public function __construct(
        private readonly UnrecordedEntries $unrecorded,
        private readonly CurrentBranch $currentBranch,
    ) {}

    /**
     * @return array{rate: ?float, present: int, excused: int, absent: int, totalAbsences: int, unrecordedCount: int}
     */
    public function forMonth(?CarbonInterface $month = null): array
    {
        $ref = CarbonImmutable::instance($month ?? now());
        $start = $ref->startOfMonth();
        $end = $ref->endOfMonth();
        $branchId = $this->currentBranch->id();

        $counts = AttendanceRecord::query()
            ->join('attendance_sheets', 'attendance_sheets.id', '=', 'attendance_records.sheet_id')
            ->when($branchId !== null, static fn ($q) => $q->where('attendance_sheets.branch_id', $branchId))
            ->whereBetween('attendance_sheets.recorded_at', [$start, $end])
            ->groupBy('attendance_records.status')
            ->selectRaw('attendance_records.status, COUNT(*) as aggregate')
            ->pluck('aggregate', 'attendance_records.status');

        $present = (int) ($counts[AttendanceStatus::Present->value] ?? 0);
        $excused = (int) ($counts[AttendanceStatus::Excused->value] ?? 0);
        $absent = (int) ($counts[AttendanceStatus::Absent->value] ?? 0);

        return [
            'rate' => AttendanceRules::rate($present, $excused, $absent),
            'present' => $present,
            'excused' => $excused,
            'absent' => $absent,
            'totalAbsences' => AttendanceRules::absences($excused, $absent),
            'unrecordedCount' => $this->unrecorded->count(),
        ];
    }
}
