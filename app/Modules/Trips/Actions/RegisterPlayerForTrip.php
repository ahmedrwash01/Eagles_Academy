<?php

declare(strict_types=1);

namespace App\Modules\Trips\Actions;

use App\Modules\Players\Models\Player;
use App\Modules\Trips\Enums\RegistrationSource;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Exceptions\RegistrationClosed;
use App\Modules\Trips\Exceptions\TripFull;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripRegistration;
use App\Modules\Trips\Support\TripState;
use Illuminate\Support\Facades\DB;

final class RegisterPlayerForTrip
{
    public function handle(
        Trip $trip,
        Player $player,
        RegistrationSource $source = RegistrationSource::Manual,
    ): TripRegistration {
        return DB::transaction(function () use ($trip, $player, $source): TripRegistration {
            /** @var Trip $locked */
            $locked = Trip::withoutBranchScope()->whereKey($trip->id)->lockForUpdate()->firstOrFail();

            $existing = TripRegistration::query()
                ->where('trip_id', $locked->id)
                ->where('player_id', $player->id)
                ->first();

            if ($existing !== null && $existing->status === RegistrationStatus::Registered) {
                return $existing;
            }

            $activeCount = $locked->activeRegistrations()->count();
            $state = TripState::derive($locked, $activeCount);

            if ($state === TripState::FULL) {
                throw new TripFull(__('trips::messages.errors.trip_full'));
            }

            if ($state !== TripState::OPEN) {
                throw new RegistrationClosed(__('trips::messages.errors.registration_closed'));
            }

            if ($existing !== null) {
                $existing->update([
                    'amount' => $locked->price,
                    'source' => $source,
                    'status' => RegistrationStatus::Registered,
                    'payment_id' => null,
                    'registered_at' => now(),
                    'cancelled_at' => null,
                    'cancelled_by' => null,
                ]);

                return $existing;
            }

            return TripRegistration::query()->create([
                'trip_id' => $locked->id,
                'player_id' => $player->id,
                'amount' => $locked->price,
                'source' => $source,
                'status' => RegistrationStatus::Registered,
                'registered_at' => now(),
            ]);
        });
    }
}
