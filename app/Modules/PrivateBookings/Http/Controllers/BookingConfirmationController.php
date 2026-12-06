<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use App\Modules\PrivateBookings\Actions\ConfirmPrivateBooking;
use App\Modules\PrivateBookings\Actions\ScheduleBookingSessions;
use App\Modules\PrivateBookings\DTOs\SessionSlot;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Exceptions\BookingNotConfirmable;
use App\Modules\PrivateBookings\Exceptions\CoachNotAvailable;
use App\Modules\PrivateBookings\Http\Requests\ConfirmBookingRequest;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\Training\Exceptions\ScheduleConflictException;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

final class BookingConfirmationController
{
    public function __invoke(
        ConfirmBookingRequest $request,
        PrivateBooking $booking,
        ConfirmPrivateBooking $confirm,
        ScheduleBookingSessions $schedule,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $coach = Coach::query()->findOrFail($request->integer('coach_id'));

        /** @var list<array{date: string, start_time: string, pitch_id?: int|string|null}> $rawSlots */
        $rawSlots = $request->validated('slots');
        $slots = [];

        foreach ($rawSlots as $slot) {
            $startsAt = CarbonImmutable::parse($slot['date'].' '.$slot['start_time']);
            $endsAt = $startsAt->addMinutes($booking->session_minutes);
            $pitchId = isset($slot['pitch_id']) && $slot['pitch_id'] !== '' ? (int) $slot['pitch_id'] : null;
            $slots[] = new SessionSlot($startsAt, $endsAt, $pitchId);
        }

        try {
            if ($booking->status === BookingStatus::Pending) {
                $confirm->execute($booking, $coach, $slots, $user->id);
            } else {
                $schedule->execute($booking, $booking->coach ?? $coach, $slots);
            }
        } catch (BookingNotConfirmable|CoachNotAvailable|ScheduleConflictException $e) {
            return back()
                ->withErrors(['confirm' => $e->getMessage()])
                ->withInput();
        }

        return to_route('private-bookings.index', ['booking' => $booking->id])
            ->with('status', __('private-bookings::messages.flash.confirmed'));
    }
}
