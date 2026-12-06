<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Http\Controllers;

use App\Modules\Coaches\Models\Coach;
use App\Modules\PrivateBookings\Actions\ChangeBookingCoach;
use App\Modules\PrivateBookings\DTOs\SessionSlot;
use App\Modules\PrivateBookings\Exceptions\BookingNotConfirmable;
use App\Modules\PrivateBookings\Exceptions\CoachNotAvailable;
use App\Modules\PrivateBookings\Http\Requests\ChangeCoachRequest;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Queries\CoachAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class BookingCoachController
{
    public function edit(PrivateBooking $booking, CoachAvailability $availability): View
    {
        $booking->load(['player', 'coach', 'sessions']);
        $futureSlots = $booking->sessions
            ->filter(static fn ($s): bool => $s->cancelled_at === null && $s->starts_at->gt(now()))
            ->map(static fn ($s): SessionSlot => new SessionSlot(
                CarbonImmutable::instance($s->starts_at),
                CarbonImmutable::instance($s->ends_at),
                $s->pitch_id,
            ))
            ->values()
            ->all();

        return view('private-bookings::coach-edit', [
            'booking' => $booking,
            'coaches' => $availability->forBooking($booking, $futureSlots),
        ]);
    }

    public function update(
        ChangeCoachRequest $request,
        PrivateBooking $booking,
        ChangeBookingCoach $changeCoach,
    ): RedirectResponse {
        $newCoach = Coach::query()->findOrFail($request->integer('coach_id'));

        try {
            $changeCoach->execute($booking, $newCoach);
        } catch (BookingNotConfirmable|CoachNotAvailable $e) {
            return back()->withErrors(['coach_id' => $e->getMessage()]);
        }

        return to_route('private-bookings.index', ['booking' => $booking->id])
            ->with('status', __('private-bookings::messages.flash.coach_changed'));
    }
}
