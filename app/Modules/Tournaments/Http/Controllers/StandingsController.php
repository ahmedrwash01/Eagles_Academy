<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Http\Controllers;

use App\Modules\Academy\Models\Competition;
use App\Modules\Tournaments\Actions\SaveStandings;
use App\Modules\Tournaments\Actions\SyncAcademyStandings;
use App\Modules\Tournaments\Http\Requests\SaveStandingsRequest;
use Illuminate\Http\RedirectResponse;

final class StandingsController
{
    public function update(SaveStandingsRequest $request, Competition $competition, SaveStandings $action): RedirectResponse
    {
        $action->handle($competition, $request->rows());

        return redirect()->route('content.tournaments.index', ['item' => $competition->id])
            ->with('status', __('tournaments::messages.flash.standings_saved'));
    }

    public function sync(Competition $competition, SyncAcademyStandings $action): RedirectResponse
    {
        $action->handle($competition);

        return redirect()->route('content.tournaments.index', ['item' => $competition->id])
            ->with('status', __('tournaments::messages.flash.standings_synced'));
    }
}
