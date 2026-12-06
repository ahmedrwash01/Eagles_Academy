<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Queries;

use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Shared\Enums\RecordedVia;
use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\DTOs\ScheduleEntry;
use App\Modules\Training\Queries\ScheduleEntries;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class WeekAttendance
{
    public function __construct(private readonly ScheduleEntries $entries) {}

    /**
     * @return array{
     *     week: AcademyWeek,
     *     rows: Collection<int, array{entry: ScheduleEntry, key: string, state: string, present: int, absences: int, badgeKey: ?string}>,
     *     prevWeek: string,
     *     nextWeek: string
     * }
     */
    public function forWeek(?string $weekDate): array
    {
        $parsed = null;
        if ($weekDate !== null && $weekDate !== '') {
            try {
                $parsed = CarbonImmutable::parse($weekDate);
            } catch (\Throwable) {
                $parsed = null;
            }
        }

        $week = AcademyWeek::forDate($parsed);
        $entries = $this->entries->between($week->start, $week->end);
        $sheets = $this->loadSheets($entries);
        $counts = $this->loadCounts($sheets);
        $now = CarbonImmutable::now();

        $rows = $entries->map(function (ScheduleEntry $entry) use ($sheets, $counts, $now): array {
            $key = "{$entry->source}-{$entry->id}";
            $sheet = $sheets[$key] ?? null;

            if ($sheet !== null) {
                $sheetCounts = $counts[$sheet->id] ?? [];
                $present = $sheetCounts[AttendanceStatus::Present->value] ?? 0;
                $absences = ($sheetCounts[AttendanceStatus::Excused->value] ?? 0)
                    + ($sheetCounts[AttendanceStatus::Absent->value] ?? 0);

                return [
                    'entry' => $entry,
                    'key' => $key,
                    'state' => 'recorded',
                    'present' => $present,
                    'absences' => $absences,
                    'badgeKey' => $this->badgeKey($sheet),
                ];
            }

            return [
                'entry' => $entry,
                'key' => $key,
                'state' => $entry->startsAt->gt($now) ? 'upcoming' : 'unrecorded',
                'present' => 0,
                'absences' => 0,
                'badgeKey' => null,
            ];
        });

        return [
            'week' => $week,
            'rows' => $rows,
            'prevWeek' => $week->start->subWeek()->toDateString(),
            'nextWeek' => $week->start->addWeek()->toDateString(),
        ];
    }

    /**
     * @param  Collection<int, ScheduleEntry>  $entries
     * @return array<string, AttendanceSheet>
     */
    private function loadSheets(Collection $entries): array
    {
        if ($entries->isEmpty()) {
            return [];
        }

        $sessionIds = $entries->where('source', 'session')->pluck('id')->all();
        $fixtureIds = $entries->where('source', 'fixture')->pluck('id')->all();

        return AttendanceSheet::query()
            ->where(static function ($q) use ($sessionIds, $fixtureIds): void {
                if ($sessionIds !== []) {
                    $q->orWhere(fn ($sub) => $sub->where('attendable_type', 'session')->whereIn('attendable_id', $sessionIds));
                }
                if ($fixtureIds !== []) {
                    $q->orWhere(fn ($sub) => $sub->where('attendable_type', 'fixture')->whereIn('attendable_id', $fixtureIds));
                }
            })
            ->get()
            ->keyBy(static fn (AttendanceSheet $s): string => "{$s->attendable_type}-{$s->attendable_id}")
            ->all();
    }

    /**
     * @param  array<string, AttendanceSheet>  $sheets
     * @return array<int, array<string, int>>
     */
    private function loadCounts(array $sheets): array
    {
        $sheetIds = array_map(static fn (AttendanceSheet $s): int => $s->id, array_values($sheets));
        if ($sheetIds === []) {
            return [];
        }

        $rows = AttendanceRecord::query()
            ->whereIn('sheet_id', $sheetIds)
            ->groupBy('sheet_id', 'status')
            ->selectRaw('sheet_id, status, COUNT(*) as aggregate')
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $status = $row->status->value;
            $grouped[$row->sheet_id][$status] = (int) $row->getAttribute('aggregate');
        }

        return $grouped;
    }

    private function badgeKey(AttendanceSheet $sheet): string
    {
        if ($sheet->edited_at !== null) {
            return 'attendance::messages.badges.edited_by_management';
        }

        return $sheet->recorded_via === RecordedVia::CoachApp
            ? 'attendance::messages.badges.recorded_by_coach'
            : 'attendance::messages.badges.recorded_by_management';
    }
}
