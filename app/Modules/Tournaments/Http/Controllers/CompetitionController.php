<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Http\Controllers;

use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Content\Services\ContentTabRegistry;
use App\Modules\Tournaments\Actions\DeleteCompetition;
use App\Modules\Tournaments\Actions\SaveCompetition;
use App\Modules\Tournaments\Http\Requests\SaveCompetitionRequest;
use App\Modules\Tournaments\Queries\CompetitionList;
use App\Modules\Tournaments\Queries\CompetitionResults;
use App\Modules\Tournaments\Queries\NextCompetitionMatch;
use App\Modules\Tournaments\Queries\StandingsTable;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CompetitionController
{
    public function index(
        Request $request,
        CompetitionList $competitionsQuery,
        StandingsTable $standingsQuery,
        CompetitionResults $resultsQuery,
        NextCompetitionMatch $nextMatchQuery,
        ContentTabRegistry $tabs,
        AccessService $access,
    ): View {
        $competitions = $competitionsQuery->all();
        $itemId = $request->integer('item');
        $creating = $request->boolean('new');
        $selected = $creating ? null : ($itemId > 0
            ? Competition::query()->with(['teams:id,name_ar,name_en', 'transfers'])->find($itemId)
            : $competitions->first()?->load(['teams:id,name_ar,name_en', 'transfers']));

        /** @var User $user */
        $user = $request->user();

        return view('tournaments::index', [
            'tabs' => $tabs->all(),
            'activeTab' => 'tournaments',
            'competitions' => $competitions,
            'selected' => $selected,
            'creating' => $creating,
            'teams' => Team::query()->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']),
            'standings' => $selected !== null ? $standingsQuery->forCompetition($selected) : collect(),
            'results' => $selected !== null ? $resultsQuery->forCompetition($selected) : collect(),
            'nextMatch' => $selected !== null ? $nextMatchQuery->forCompetition($selected) : null,
            'canOpenAcademyPages' => $access->canAccess($user, PageKey::AcademyPages),
        ]);
    }

    public function store(SaveCompetitionRequest $request, SaveCompetition $action): RedirectResponse
    {
        $teamIds = array_map(static fn ($id): int => (int) $id, (array) $request->input('team_ids', []));
        $competition = $action->handle(
            null,
            $request->string('name_ar')->trim()->toString(),
            $request->string('name_en')->trim()->toString(),
            $request->filled('season') ? $request->string('season')->trim()->toString() : null,
            $request->string('status')->toString(),
            $request->boolean('is_published'),
            $teamIds,
        );

        return redirect()->route('content.tournaments.index', ['item' => $competition->id])
            ->with('status', __('tournaments::messages.flash.saved'));
    }

    public function update(SaveCompetitionRequest $request, Competition $competition, SaveCompetition $action): RedirectResponse
    {
        $teamIds = array_map(static fn ($id): int => (int) $id, (array) $request->input('team_ids', []));
        $updated = $action->handle(
            $competition,
            $request->string('name_ar')->trim()->toString(),
            $request->string('name_en')->trim()->toString(),
            $request->filled('season') ? $request->string('season')->trim()->toString() : null,
            $request->string('status')->toString(),
            $request->boolean('is_published'),
            $teamIds,
        );

        return redirect()->route('content.tournaments.index', ['item' => $updated->id])
            ->with('status', __('tournaments::messages.flash.saved'));
    }

    public function destroy(Competition $competition, DeleteCompetition $action): RedirectResponse
    {
        try {
            $action->handle($competition);
        } catch (DomainException $e) {
            return redirect()->route('content.tournaments.index', ['item' => $competition->id])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('content.tournaments.index')
            ->with('status', __('tournaments::messages.flash.deleted'));
    }
}
