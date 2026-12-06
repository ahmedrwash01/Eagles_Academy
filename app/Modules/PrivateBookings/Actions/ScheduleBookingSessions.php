<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Actions;

use App\Modules\Coaches\Models\Coach;
use App\Modules\PrivateBookings\DTOs\SessionSlot;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Exceptions\BookingNotConfirmable;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Support\BookingRules;
use App\Modules\Training\Actions\CreateSession;
use App\Modules\Training\DTOs\SessionData;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Services\ConflictDetector;
use Illuminate\Support\Facades\DB;

final class ScheduleBookingSessions
{
    public function __construct(
        private readonly CreateSession $createSession,
        private readonly ConflictDetector $conflicts,
    ) {}

    /**
     * @param  list<SessionSlot>  $slots
     * @return list<int>
     */
    public function execute(PrivateBooking $booking, Coach $coach, array $slots): array
    {
        $booking->loadMissing('sessions');
        $expectedCount = BookingRules::unscheduled($booking);

        if ($expectedCount <= 0 || count($slots) !== $expectedCount) {
            throw BookingNotConfirmable::wrongSlotCount();
        }

        $now = now();
        $conflictMessages = [];

        foreach ($slots as $slot) {
            if ($slot->startsAt->lte($now)) {
                throw BookingNotConfirmable::slotInPast();
            }

            if ($booking->location === PrivateLocation::InPitch && $slot->pitchId === null) {
                throw BookingNotConfirmable::pitchRequired();
            }

            $pitchId = $booking->location === PrivateLocation::Outside ? null : $slot->pitchId;
            foreach ($this->conflicts->detect($slot->startsAt, $slot->endsAt, $pitchId, $coach->id, $booking->player_id) as $c) {
                $conflictMessages[] = $c['message'];
            }
        }

        if ($conflictMessages !== []) {
            throw BookingNotConfirmable::conflicts(array_values(array_unique($conflictMessages)));
        }

        return DB::transaction(function () use ($booking, $coach, $slots): array {
            $nextSeq = (int) ($booking->sessions()->max('sequence') ?? 0) + 1;
            $sessionIds = [];

            foreach ($slots as $offset => $slot) {
                $pitchId = $booking->location === PrivateLocation::Outside ? null : $slot->pitchId;
                $created = $this->createSession->execute(new SessionData(
                    type: SessionType::Private,
                    teamId: null,
                    coachId: $coach->id,
                    pitchId: $pitchId,
                    playerId: $booking->player_id,
                    startsAt: $slot->startsAt,
                    durationMinutes: $booking->session_minutes,
                    repeatWeeks: 0,
                    privateBookingId: $booking->id,
                    sequence: $nextSeq + $offset,
                ));

                $sessionIds[] = $created->first()->id;
            }

            return $sessionIds;
        });
    }
}
