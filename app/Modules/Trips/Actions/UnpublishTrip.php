<?php

declare(strict_types=1);

namespace App\Modules\Trips\Actions;

use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;

final class UnpublishTrip
{
    public function handle(Trip $trip): Trip
    {
        $trip->update(['status' => TripStatus::Draft]);

        return $trip;
    }
}
