<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Actions;

use App\Modules\Coaches\Models\Coach;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Events\PrivateBookingCoachChanged;
use App\Modules\PrivateBookings\Exceptions\CoachNotAvailable;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\Training\Services\ConflictDetector;
use Illuminate\Support\Facades\DB;

final class ChangeBookingCoach
{
    public function __construct(private readonly ConflictDetector $conflicts) {}

    public function execute(PrivateBooking $booking, Coach $newCoach): PrivateBooking
    {
        if ($booking->status !== BookingStatus::Confirmed) {
            throw CoachNotAvailable::conflicts([__('private-bookings::messages.errors.not_confirmed')]);
        }

        if ($newCoach->is_on_leave) {
            throw CoachNotAvailable::onLeave();
        }

        if ($booking->focus === BookingFocus::Goalkeepers && ! $newCoach->trains_goalkeepers) {
            throw CoachNotAvailable::goalkeepersRequired();
        }

        $futureSessions = $booking->sessions()
            ->whereNull('cancelled_at')
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get();

        $conflictMessages = [];
        foreach ($futureSessions as $session) {
            foreach ($this->conflicts->detect(
                $session->starts_at,
                $session->ends_at,
                null,
                $newCoach->id,
                null,
                ignoreSessionId: $session->id,
            ) as $conflict) {
                $conflictMessages[] = $conflict['message'];
            }
        }

        if ($conflictMessages !== []) {
            throw CoachNotAvailable::conflicts(array_values(array_unique($conflictMessages)));
        }

        $previousCoachId = $booking->coach_id;

        DB::transaction(function () use ($booking, $newCoach, $futureSessions): void {
            foreach ($futureSessions as $session) {
                $session->update(['coach_id' => $newCoach->id]);
            }

            $booking->update(['coach_id' => $newCoach->id]);
        });

        PrivateBookingCoachChanged::dispatch($booking->id, $previousCoachId, $newCoach->id);

        return $booking->refresh();
    }
}
