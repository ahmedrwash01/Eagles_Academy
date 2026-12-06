<?php

declare(strict_types=1);

namespace App\Modules\Training\Queries;

use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\Models\Pitch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class PitchOccupancy
{
    public function __construct(
        private readonly ScheduleEntries $entries,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @param  Collection<int, Pitch>  $pitches
     * @return array<int, array{bookedMinutes: int, capacityMinutes: int, percent: int}>
     */
    public function forPitches(Collection $pitches, AcademyWeek $week): array
    {
        if ($pitches->isEmpty()) {
            return [];
        }

        $capacityMinutes = $this->weeklyCapacityMinutes();
        $entries = $this->entries->between($week->start, $week->end);

        $bookedByPitch = [];
        foreach ($entries as $entry) {
            if ($entry->pitchId === null) {
                continue;
            }

            $clampedStart = $entry->startsAt->lt($week->start) ? $week->start : $entry->startsAt;
            $clampedEnd = $entry->endsAt->gt($week->end) ? $week->end : $entry->endsAt;
            $minutes = max(0, (int) $clampedStart->diffInMinutes($clampedEnd));

            $bookedByPitch[$entry->pitchId] = ($bookedByPitch[$entry->pitchId] ?? 0) + $minutes;
        }

        $result = [];
        foreach ($pitches as $pitch) {
            $booked = $bookedByPitch[$pitch->id] ?? 0;
            $percent = $capacityMinutes > 0
                ? min(100, (int) round(($booked / $capacityMinutes) * 100))
                : 0;

            $result[$pitch->id] = [
                'bookedMinutes' => $booked,
                'capacityMinutes' => $capacityMinutes,
                'percent' => $percent,
            ];
        }

        return $result;
    }

    private function weeklyCapacityMinutes(): int
    {
        $open = CarbonImmutable::createFromFormat('H:i', $this->settings->time(SettingKey::PitchOpenTime));
        $close = CarbonImmutable::createFromFormat('H:i', $this->settings->time(SettingKey::PitchCloseTime));

        if ($open === null || $close === null || $close->lte($open)) {
            return 12 * 60 * 7;
        }

        return (int) $open->diffInMinutes($close) * 7;
    }
}
