<?php

declare(strict_types=1);

namespace App\Modules\Trips\Http\Controllers;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Content\Services\ContentTabRegistry;
use App\Modules\Trips\Actions\DeleteTrip;
use App\Modules\Trips\Actions\SaveTrip;
use App\Modules\Trips\Http\Requests\SaveTripRequest;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Queries\TripList;
use App\Modules\Trips\Queries\TripRegistrants;
use App\Modules\Trips\Queries\TripStats;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TripController
{
    public function index(
        Request $request,
        TripList $tripList,
        TripRegistrants $registrantsQuery,
        TripStats $statsQuery,
        ContentTabRegistry $tabs,
        AccessService $access,
    ): View {
        $filter = $request->string('filter')->toString() ?: null;
        $search = $request->string('search')->toString() ?: null;
        $itemId = $request->integer('item');
        $selected = $itemId > 0 ? Trip::query()->find($itemId) : null;

        /** @var User $user */
        $user = $request->user();

        return view('trips::index', [
            'tabs' => $tabs->all(),
            'activeTab' => 'trips',
            'trips' => $tripList->paginate($filter, $search),
            'counts' => $tripList->counts(),
            'filters' => ['filter' => $filter, 'search' => $search],
            'selected' => $selected,
            'creating' => $selected === null && $request->boolean('new'),
            'registrants' => $selected !== null ? $registrantsQuery->forTrip($selected) : collect(),
            'stats' => $selected !== null ? $statsQuery->forTrip($selected) : null,
            'canOpenAcademyPages' => $access->canAccess($user, PageKey::AcademyPages),
        ]);
    }

    public function store(SaveTripRequest $request, CurrentBranch $branch, SaveTrip $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $trip = $action->handle(null, $request->toDto(), $branch->id(), $user->id);

        return redirect()->route('content.trips.index', ['item' => $trip->id])
            ->with('status', __('trips::messages.flash.saved'));
    }

    public function update(SaveTripRequest $request, Trip $trip, CurrentBranch $branch, SaveTrip $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $updated = $action->handle($trip, $request->toDto(), $branch->id(), $user->id);

        return redirect()->route('content.trips.index', ['item' => $updated->id])
            ->with('status', __('trips::messages.flash.saved'));
    }

    public function destroy(Trip $trip, DeleteTrip $action): RedirectResponse
    {
        try {
            $action->handle($trip);
        } catch (DomainException $e) {
            return redirect()->route('content.trips.index', ['item' => $trip->id])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('content.trips.index')
            ->with('status', __('trips::messages.flash.deleted'));
    }
}
