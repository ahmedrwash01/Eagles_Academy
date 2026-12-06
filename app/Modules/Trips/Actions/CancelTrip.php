<?php

declare(strict_types=1);

namespace App\Modules\Trips\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Events\TripCancelled;
use App\Modules\Trips\Exceptions\TripCannotBeCancelled;
use App\Modules\Trips\Models\Trip;
use Illuminate\Support\Facades\DB;

final class CancelTrip
{
    public function handle(Trip $trip, int $userId): Trip
    {
        $hasPaid = $trip->registrations()
            ->whereHas('payment', static fn ($q) => $q->where('status', PaymentStatus::Confirmed->value))
            ->exists();

        if ($hasPaid) {
            throw new TripCannotBeCancelled(__('trips::messages.errors.cannot_cancel_paid'));
        }

        /** @var list<int> $playerIds */
        $playerIds = DB::transaction(function () use ($trip, $userId): array {
            $active = $trip->activeRegistrations()->get(['id', 'player_id']);
            $ids = $active->pluck('player_id')->map(static fn ($id): int => (int) $id)->values()->all();

            $trip->activeRegistrations()->update([
                'status' => RegistrationStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
            ]);

            $trip->update(['status' => TripStatus::Cancelled]);

            return $ids;
        });

        TripCancelled::dispatch($trip->id, $playerIds);

        return $trip;
    }
}
