<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Controllers;

use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Training\Queries\ScheduleWeekGrid;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ScheduleController
{
    public function __invoke(Request $request, ScheduleWeekGrid $grid): View
    {
        $week = $request->query('week');
        $pitchId = $request->filled('pitch') ? (int) $request->query('pitch') : null;

        /** @var User|null $user */
        $user = $request->user();
        $coachId = null;
        $teamIds = null;
        if ($user !== null && ! $user->is_owner) {
            $coach = $user->coach;
            if ($coach !== null) {
                $coachId = $coach->id;
                $teamIds = Team::query()->where('coach_id', $coachId)->pluck('id')->all();
            }
        }

        return view('training::schedule.index', [
            'selectedPitchId' => $pitchId,
            ...$grid->fetch(is_string($week) ? $week : null, $pitchId, $coachId, $teamIds),
        ]);
    }
}
