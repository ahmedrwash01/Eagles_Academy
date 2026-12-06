<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Http\Controllers;

use App\Modules\Academy\Models\Competition;
use App\Modules\Tournaments\Http\Requests\RecordResultRequest;
use App\Modules\Training\Actions\RecordFixtureResult;
use App\Modules\Training\Models\Fixture;
use DomainException;
use Illuminate\Http\RedirectResponse;

final class ResultController
{
    public function update(
        RecordResultRequest $request,
        Competition $competition,
        Fixture $fixture,
        RecordFixtureResult $action,
    ): RedirectResponse {
        $our = $request->filled('our_score') ? $request->integer('our_score') : null;
        $opp = $request->filled('opponent_score') ? $request->integer('opponent_score') : null;

        try {
            $action->handle($fixture, $our, $opp);
        } catch (DomainException $e) {
            return redirect()->route('content.tournaments.index', ['item' => $competition->id])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('content.tournaments.index', ['item' => $competition->id])
            ->with('status', __('tournaments::messages.flash.result_saved'));
    }
}
