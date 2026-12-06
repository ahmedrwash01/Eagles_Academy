<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Coaches\Models\Coach;
use App\Modules\PrivateBookings\DTOs\SessionSlot;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Events\PrivateBookingConfirmed;
use App\Modules\PrivateBookings\Exceptions\BookingNotConfirmable;
use App\Modules\PrivateBookings\Exceptions\CoachNotAvailable;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use Illuminate\Support\Facades\DB;

final class ConfirmPrivateBooking
{
    public function __construct(private readonly ScheduleBookingSessions $scheduler) {}

    /**
     * @param  list<SessionSlot>  $slots
     */
    public function execute(PrivateBooking $booking, Coach $coach, array $slots, int $confirmedByUserId): PrivateBooking
    {
        if ($booking->status !== BookingStatus::Pending) {
            throw BookingNotConfirmable::notPending();
        }

        if ($booking->payment_id !== null) {
            $booking->loadMissing('payment');
            if ($booking->payment?->status !== PaymentStatus::Confirmed) {
                throw BookingNotConfirmable::paymentNotConfirmed();
            }
        }

        if ($coach->is_on_leave) {
            throw CoachNotAvailable::onLeave();
        }

        if ($booking->focus === BookingFocus::Goalkeepers && ! $coach->trains_goalkeepers) {
            throw CoachNotAvailable::goalkeepersRequired();
        }

        $sessionIds = DB::transaction(function () use ($booking, $coach, $slots, $confirmedByUserId): array {
            $ids = $this->scheduler->execute($booking, $coach, $slots);

            $booking->update([
                'status' => BookingStatus::Confirmed,
                'coach_id' => $coach->id,
                'confirmed_at' => now(),
                'confirmed_by' => $confirmedByUserId,
            ]);

            return $ids;
        });

        PrivateBookingConfirmed::dispatch($booking->id, $coach->id, $sessionIds);

        return $booking->refresh();
    }
}
