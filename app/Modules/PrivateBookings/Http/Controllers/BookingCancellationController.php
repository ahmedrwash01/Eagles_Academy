<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\PrivateBookings\Actions\CancelPrivateBooking;
use App\Modules\PrivateBookings\Exceptions\BookingNotConfirmable;
use App\Modules\PrivateBookings\Http\Requests\CancelBookingRequest;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use Illuminate\Http\RedirectResponse;

final class BookingCancellationController
{
    public function __invoke(
        CancelBookingRequest $request,
        PrivateBooking $booking,
        CancelPrivateBooking $cancel,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        try {
            $cancel->execute($booking, $user->id, $request->validated('reason'));
        } catch (BookingNotConfirmable $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return to_route('private-bookings.index')
            ->with('status', __('private-bookings::messages.flash.cancelled'));
    }
}
