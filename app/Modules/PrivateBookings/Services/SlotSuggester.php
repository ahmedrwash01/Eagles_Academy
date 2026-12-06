<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Services;

use App\Modules\Coaches\Models\Coach;
use App\Modules\PrivateBookings\DTOs\SessionSlot;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Support\BookingRules;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Services\ConflictDetector;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class SlotSuggester
{
    public function __construct(
        private readonly ConflictDetector $conflicts,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @return list<SessionSlot>
     */
    public function suggest(
        PrivateBooking $booking,
        Coach $coach,
        ?CarbonInterface $startDate = null,
        ?int $count = null,
    ): array {
        $target = $count ?? BookingRules::unscheduled($booking);
        if ($target <= 0) {
            return [];
        }

        $preferredDays = $booking->preferred_days !== [] ? $booking->preferred_days : [0, 2];
        $openTime = $this->settings->time(SettingKey::PitchOpenTime);
        $closeTime = $this->settings->time(SettingKey::PitchCloseTime);
        $baseStart = $this->roundedAfterTime($booking->preferred_after_time, $openTime);

        $pitches = $booking->location === PrivateLocation::InPitch
            ? Pitch::query()->orderBy('id')->get(['id'])
            : collect();

        $slots = [];
        $now = CarbonImmutable::now();
        $day = CarbonImmutable::instance($startDate ?? $now)->startOfDay();
        if ($day->lt($now->startOfDay())) {
            $day = $now->startOfDay();
        }

        for ($i = 0; $i < 120 && count($slots) < $target; $i++, $day = $day->addDay()) {
            if (! in_array($day->dayOfWeek, $preferredDays, true)) {
                continue;
            }

            $placed = $this->findSlotOnDay($day, $baseStart, $closeTime, $booking, $coach, $pitches, $now);
            if ($placed !== null) {
                $slots[] = $placed;
            }
        }

        while (count($slots) < $target) {
            $fallbackDay = $day->addDays(count($slots));
            $start = $fallbackDay->setTimeFromTimeString($baseStart);
            $slots[] = new SessionSlot(
                startsAt: $start,
                endsAt: $start->addMinutes($booking->session_minutes),
                pitchId: $pitches->first()?->id,
                conflictReason: __('private-bookings::messages.conflicts.unplaceable'),
            );
        }

        return $slots;
    }

    /**
     * @param  Collection<int, Pitch>  $pitches
     */
    private function findSlotOnDay(
        CarbonImmutable $day,
        string $baseStart,
        string $closeTime,
        PrivateBooking $booking,
        Coach $coach,
        $pitches,
        CarbonImmutable $now,
    ): ?SessionSlot {
        $windowClose = $day->setTimeFromTimeString($closeTime);
        $candidate = $day->setTimeFromTimeString($baseStart);

        while ($candidate->addMinutes($booking->session_minutes)->lte($windowClose)) {
            if ($candidate->gt($now)) {
                $end = $candidate->addMinutes($booking->session_minutes);

                if ($booking->location === PrivateLocation::Outside) {
                    if ($this->conflicts->detect($candidate, $end, null, $coach->id, $booking->player_id) === []) {
                        return new SessionSlot($candidate, $end, null);
                    }
                } else {
                    foreach ($pitches as $pitch) {
                        if ($this->conflicts->detect($candidate, $end, $pitch->id, $coach->id, $booking->player_id) === []) {
                            return new SessionSlot($candidate, $end, $pitch->id);
                        }
                    }
                }
            }

            $candidate = $candidate->addHour();
        }

        return null;
    }

    private function roundedAfterTime(?string $preferred, string $openTime): string
    {
        if ($preferred === null || trim($preferred) === '') {
            return $openTime;
        }

        $time = CarbonImmutable::parse($preferred);
        $rounded = $time->minute > 0 ? $time->addHour()->setMinute(0) : $time->setMinute(0);

        return $rounded->format('H:i') < $openTime ? $openTime : $rounded->format('H:i');
    }
}
