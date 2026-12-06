<?php

declare(strict_types=1);

namespace App\Modules\Academy\Http\Controllers;

use App\Modules\Academy\Actions\CreateTeam;
use App\Modules\Academy\Actions\DeleteTeam;
use App\Modules\Academy\Actions\UpdateTeam;
use App\Modules\Academy\Exceptions\TeamCannotBeDeleted;
use App\Modules\Academy\Http\Requests\StoreTeamRequest;
use App\Modules\Academy\Http\Requests\UpdateTeamRequest;
use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Queries\TeamFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class TeamController
{
    public function create(TeamFormOptions $options): View
    {
        return view('academy::teams.create', $options->fetch());
    }

    public function store(StoreTeamRequest $request, CreateTeam $action): RedirectResponse
    {
        $team = $action->execute($request->toDto());

        return redirect()
            ->route('coaches.index')
            ->with('toast_success', __('academy::messages.teams.created', ['name' => $team->name]));
    }

    public function edit(Team $team, TeamFormOptions $options): View
    {
        $team->load('competitions:id');

        return view('academy::teams.edit', [
            'team' => $team,
            ...$options->fetch(),
        ]);
    }

    public function update(UpdateTeamRequest $request, Team $team, UpdateTeam $action): RedirectResponse
    {
        $updated = $action->execute($team, $request->toDto());

        return redirect()
            ->route('coaches.index')
            ->with('toast_success', __('academy::messages.teams.updated', ['name' => $updated->name]));
    }

    public function destroy(Team $team, DeleteTeam $action): RedirectResponse
    {
        try {
            $action->execute($team);
        } catch (TeamCannotBeDeleted $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('coaches.index')
            ->with('toast_success', __('academy::messages.teams.deleted'));
    }
}
