<?php

declare(strict_types=1);

namespace App\Modules\Trips\Actions;

use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Events\TripRegistrationOpened;
use App\Modules\Trips\Models\Trip;
use Illuminate\Support\Facades\DB;

final class OpenDueTripRegistrations
{
    public function handle(): int
    {
        $trips = Trip::withoutBranchScope()
            ->where('status', TripStatus::Published->value)
            ->whereNotNull('registration_opens_at')
            ->where('registration_opens_at', '<=', now())
            ->where('notify_on_publish', true)
            ->whereNull('registration_notified_at')
            ->get();

        foreach ($trips as $trip) {
            DB::transaction(static function () use ($trip): void {
                $trip->update(['registration_notified_at' => now()]);
            });

            TripRegistrationOpened::dispatch($trip->id, $trip->seats_total, (string) $trip->price);
        }

        return $trips->count();
    }
}
