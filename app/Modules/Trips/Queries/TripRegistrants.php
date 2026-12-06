<?php

declare(strict_types=1);

namespace App\Modules\Trips\Queries;

use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripRegistration;
use Illuminate\Database\Eloquent\Collection;

final class TripRegistrants
{
    /** @return Collection<int, TripRegistration> */
    public function forTrip(Trip $trip): Collection
    {
        return $trip->registrations()
            ->with(['player.guardian', 'payment'])
            ->orderBy('status')
            ->orderByDesc('registered_at')
            ->get();
    }
}
