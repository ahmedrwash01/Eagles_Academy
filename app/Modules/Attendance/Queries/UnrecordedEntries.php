<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Queries;

use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Training\DTOs\ScheduleEntry;
use App\Modules\Training\Queries\ScheduleEntries;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class UnrecordedEntries
{
    public function __construct(
        private readonly ScheduleEntries $entries,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @return Collection<int, ScheduleEntry>
     */
    public function endedBefore(?CarbonInterface $cutoff = null, ?CarbonInterface $now = null): Collection
    {
        $ref = CarbonImmutable::instance($now ?? now());
        $endedCutoff = CarbonImmutable::instance($cutoff ?? $ref);
        $lookbackDays = max(1, $this->settings->int(SettingKey::AttendanceLookbackDays));

        $candidates = $this->entries
            ->between($ref->subDays($lookbackDays), $ref)
            ->filter(static fn (ScheduleEntry $entry): bool => $entry->endsAt->lte($endedCutoff))
            ->values();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $existingKeys = AttendanceSheet::query()
            ->where('recorded_at', '>=', $ref->subDays($lookbackDays + 30))
            ->get(['attendable_type', 'attendable_id'])
            ->map(static fn (AttendanceSheet $sheet): string => "{$sheet->attendable_type}-{$sheet->attendable_id}")
            ->flip();

        return $candidates
            ->reject(static fn (ScheduleEntry $entry): bool => $existingKeys->has("{$entry->source}-{$entry->id}"))
            ->values();
    }

    public function count(?CarbonInterface $now = null): int
    {
        return $this->endedBefore($now, $now)->count();
    }
}
