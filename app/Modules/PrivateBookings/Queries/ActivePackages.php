<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Queries;

use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Support\BookingRules;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Collection;

final class ActivePackages
{
    /**
     * @return Collection<int, array{
     *     booking: PrivateBooking,
     *     consumed: int,
     *     remaining: int,
     *     unscheduled: int,
     *     percent: int,
     *     nextSession: ?TrainingSession
     * }>
     */
    public function fetch(): Collection
    {
        $now = now();

        $bookings = PrivateBooking::query()
            ->where('status', BookingStatus::Confirmed)
            ->with([
                'player:id,name,birth_date,guardian_id',
                'player.guardian:id,phone,address',
                'package:id,location,sessions_count',
                'coach:id,name',
                'sessions' => static fn ($q) => $q
                    ->whereNull('cancelled_at')
                    ->with('pitch:id,name_ar,name_en')
                    ->orderBy('starts_at'),
            ])
            ->orderByDesc('confirmed_at')
            ->get();

        return $bookings
            ->filter(static fn (PrivateBooking $b): bool => BookingRules::isActivePackage($b, $now))
            ->map(static function (PrivateBooking $booking) use ($now): array {
                $consumed = BookingRules::consumed($booking, $now);
                $remaining = BookingRules::remaining($booking, $now);
                $unscheduled = BookingRules::unscheduled($booking);
                $nextSession = $booking->sessions->first(static fn (TrainingSession $s): bool => $s->starts_at->gt($now));

                return [
                    'booking' => $booking,
                    'consumed' => $consumed,
                    'remaining' => $remaining,
                    'unscheduled' => $unscheduled,
                    'percent' => $booking->sessions_total > 0 ? (int) round(($consumed / $booking->sessions_total) * 100) : 0,
                    'nextSession' => $nextSession,
                ];
            })
            ->values();
    }
}
