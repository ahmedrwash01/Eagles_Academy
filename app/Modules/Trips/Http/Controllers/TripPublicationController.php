<?php

declare(strict_types=1);

namespace App\Modules\Trips\Http\Controllers;

use App\Modules\Trips\Actions\UnpublishTrip;
use App\Modules\Trips\Models\Trip;
use Illuminate\Http\RedirectResponse;

final class TripPublicationController
{
    public function unpublish(Trip $trip, UnpublishTrip $action): RedirectResponse
    {
        $action->handle($trip);

        return redirect()->route('content.trips.index', ['item' => $trip->id])
            ->with('status', __('trips::messages.flash.unpublished'));
    }
}
