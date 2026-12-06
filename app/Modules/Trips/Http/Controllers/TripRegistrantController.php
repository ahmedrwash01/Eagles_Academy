<?php

declare(strict_types=1);

namespace App\Modules\Trips\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Players\Models\Player;
use App\Modules\Trips\Actions\CancelTripRegistration;
use App\Modules\Trips\Actions\RegisterPlayerForTrip;
use App\Modules\Trips\Enums\RegistrationSource;
use App\Modules\Trips\Exceptions\RegistrationClosed;
use App\Modules\Trips\Exceptions\TripFull;
use App\Modules\Trips\Exports\TripRegistrantsExport;
use App\Modules\Trips\Http\Requests\RegisterPlayerRequest;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripRegistration;
use App\Modules\Trips\Queries\TripRegistrants;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class TripRegistrantController
{
    public function store(RegisterPlayerRequest $request, Trip $trip, RegisterPlayerForTrip $action): RedirectResponse
    {
        $player = Player::query()->findOrFail($request->integer('player_id'));

        try {
            $action->handle($trip, $player, RegistrationSource::Manual);
        } catch (TripFull|RegistrationClosed $e) {
            return redirect()->route('content.trips.index', ['item' => $trip->id])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('content.trips.index', ['item' => $trip->id])
            ->with('status', __('trips::messages.flash.registrant_added'));
    }

    public function destroy(
        Request $request,
        Trip $trip,
        TripRegistration $registration,
        CancelTripRegistration $action,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        try {
            $action->handle($registration, $user->id);
        } catch (DomainException $e) {
            return redirect()->route('content.trips.index', ['item' => $trip->id])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('content.trips.index', ['item' => $trip->id])
            ->with('status', __('trips::messages.flash.registrant_cancelled'));
    }

    public function export(Trip $trip, TripRegistrants $query): BinaryFileResponse
    {
        $registrants = $query->forTrip($trip);

        return Excel::download(new TripRegistrantsExport($registrants), "trip-{$trip->id}-registrants.xlsx");
    }
}
