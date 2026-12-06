<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Queries;

use App\Modules\Coaches\Models\Coach;
use App\Modules\PrivateBookings\DTOs\SessionSlot;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\Shared\Support\Format;
use App\Modules\Training\DTOs\ScheduleEntry;
use App\Modules\Training\Queries\ScheduleEntries;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class CoachAvailability
{
    public function __construct(private readonly ScheduleEntries $entries) {}

    /**
     * @param  list<SessionSlot>  $slots
     * @return Collection<int, array{coach: Coach, allowed: bool, onLeave: bool, available: bool, summary: string, disabledReason: ?string}>
     */
    public function forBooking(PrivateBooking $booking, array $slots): Collection
    {
        $coaches = Coach::query()->orderBy('name')->get();
        if ($coaches->isEmpty()) {
            return collect();
        }

        $entries = $this->loadWindowEntries($slots);

        return $coaches->map(function (Coach $coach) use ($booking, $slots, $entries): array {
            $onLeave = $coach->is_on_leave;
            $allowed = ! ($booking->focus === BookingFocus::Goalkeepers && ! $coach->trains_goalkeepers);

            if ($onLeave) {
                $reason = (string) __('private-bookings::messages.availability.on_leave');

                return [
                    'coach' => $coach,
                    'allowed' => $allowed,
                    'onLeave' => true,
                    'available' => false,
                    'summary' => $reason,
                    'disabledReason' => $reason,
                ];
            }

            if (! $allowed) {
                $reason = (string) __('private-bookings::messages.availability.goalkeepers_only');

                return [
                    'coach' => $coach,
                    'allowed' => false,
                    'onLeave' => false,
                    'available' => false,
                    'summary' => $reason,
                    'disabledReason' => $reason,
                ];
            }

            $coachEntries = $entries->where('coachId', $coach->id);
            $busyLabels = [];
            $freeLabels = [];

            foreach ($slots as $slot) {
                $clashes = $coachEntries->contains(static fn (ScheduleEntry $e): bool => $slot->startsAt->lt($e->endsAt) && $slot->endsAt->gt($e->startsAt));
                $day = Format::date($slot->startsAt, 'l');
                if ($clashes) {
                    $busyLabels[] = "{$day} ".$slot->startsAt->format('g A');
                } else {
                    $freeLabels[] = $day;
                }
            }

            $summary = $busyLabels === []
                ? (string) __('private-bookings::messages.availability.free_all')
                : (string) __('private-bookings::messages.availability.partial', [
                    'free' => implode('، ', array_unique($freeLabels)) ?: '—',
                    'busy' => implode('، ', array_unique($busyLabels)),
                ]);

            return [
                'coach' => $coach,
                'allowed' => true,
                'onLeave' => false,
                'available' => true,
                'summary' => $summary,
                'disabledReason' => null,
            ];
        });
    }

    /**
     * @param  list<SessionSlot>  $slots
     * @return Collection<int, ScheduleEntry>
     */
    private function loadWindowEntries(array $slots): Collection
    {
        if ($slots === []) {
            return collect();
        }

        $min = CarbonImmutable::instance(min(array_map(static fn (SessionSlot $s): CarbonImmutable => $s->startsAt, $slots)));
        $max = CarbonImmutable::instance(max(array_map(static fn (SessionSlot $s): CarbonImmutable => $s->endsAt, $slots)));

        return $this->entries->between($min->subHours(2), $max->addHours(2));
    }
}
