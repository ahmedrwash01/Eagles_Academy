<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Actions;

use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Events\PrivateBookingCancelled;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\Training\Actions\CancelSession;
use Illuminate\Support\Facades\DB;

final class CancelPrivateBooking
{
    public function __construct(private readonly CancelSession $cancelSession) {}

    public function execute(PrivateBooking $booking, int $cancelledByUserId, ?string $reason = null): PrivateBooking
    {
        if ($booking->status === BookingStatus::Cancelled) {
            return $booking;
        }

        DB::transaction(function () use ($booking, $cancelledByUserId, $reason): void {
            $futureSessions = $booking->sessions()
                ->whereNull('cancelled_at')
                ->where('starts_at', '>', now())
                ->get();

            foreach ($futureSessions as $session) {
                $this->cancelSession->execute($session, $cancelledByUserId);
            }

            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $cancelledByUserId,
                'cancellation_reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            ]);
        });

        PrivateBookingCancelled::dispatch($booking->id);

        return $booking->refresh();
    }
}
