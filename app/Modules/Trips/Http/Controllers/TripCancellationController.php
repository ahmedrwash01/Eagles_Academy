<?php

declare(strict_types=1);

namespace App\Modules\Trips\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Trips\Actions\CancelTrip;
use App\Modules\Trips\Exceptions\TripCannotBeCancelled;
use App\Modules\Trips\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TripCancellationController
{
    public function __invoke(Request $request, Trip $trip, CancelTrip $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $action->handle($trip, $user->id);
        } catch (TripCannotBeCancelled $e) {
            return redirect()->route('content.trips.index', ['item' => $trip->id])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('content.trips.index', ['item' => $trip->id])
            ->with('status', __('trips::messages.flash.cancelled'));
    }
}
