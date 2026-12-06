<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Lineup\Actions\SaveLineup;
use App\Modules\Lineup\Enums\Formation;
use App\Modules\Lineup\Exceptions\StaleLineupVersionException;
use App\Modules\Lineup\Http\Requests\SaveLineupRequest;
use App\Modules\Lineup\Queries\LineupEditorData;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Models\Fixture;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class LineupController
{
    public function index(): RedirectResponse|View
    {
        $nextFixture = Fixture::query()
            ->notCancelled()
            ->where('kickoff_at', '>=', now()->startOfDay())
            ->orderBy('kickoff_at')
            ->first();

        if ($nextFixture !== null) {
            return redirect()->route('lineup.show', $nextFixture);
        }

        return view('lineup::empty');
    }

    public function show(Fixture $fixture, LineupEditorData $data): View
    {
        return view('lineup::show', $data->fetch($fixture));
    }

    public function update(SaveLineupRequest $request, Fixture $fixture, SaveLineup $action): RedirectResponse
    {
        if ($fixture->kickoff_at->isPast() || $fixture->cancelled_at !== null) {
            return back()->with('toast_error', __('lineup::messages.errors.locked'));
        }

        /** @var User $user */
        $user = $request->user();
        $intent = (string) $request->validated('intent');
        $status = $intent === 'publish' ? LineupStatus::Published : LineupStatus::Draft;

        $slots = array_map(
            static fn (mixed $v): ?int => ($v !== null && $v !== '') ? (int) $v : null,
            (array) $request->validated('slots'),
        );
        $bench = array_values(array_map('intval', (array) $request->validated('bench', [])));

        try {
            $action->execute(
                fixture: $fixture,
                formation: Formation::from((string) $request->validated('formation')),
                slots: $slots,
                bench: $bench,
                targetStatus: $status,
                expectedVersion: (int) $request->validated('lineup_version'),
                userId: $user->id,
            );
        } catch (StaleLineupVersionException $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        $toast = $status === LineupStatus::Published
            ? __('lineup::messages.published_toast')
            : __('lineup::messages.draft_saved_toast');

        return redirect()->route('lineup.show', $fixture)->with('toast_success', $toast);
    }
}
