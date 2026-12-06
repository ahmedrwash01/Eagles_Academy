<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Training\Actions\CancelFixture;
use App\Modules\Training\Actions\CreateFixture;
use App\Modules\Training\Actions\UpdateFixture;
use App\Modules\Training\Exceptions\ScheduleConflictException;
use App\Modules\Training\Http\Requests\StoreFixtureRequest;
use App\Modules\Training\Http\Requests\UpdateFixtureRequest;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Queries\ScheduleFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class FixtureController
{
    public function create(Request $request, ScheduleFormOptions $options): View
    {
        return view('training::matches.create', [
            'prefillDate' => (string) $request->query('date', now()->toDateString()),
            ...$options->fetch(),
        ]);
    }

    public function store(StoreFixtureRequest $request, CreateFixture $action): RedirectResponse
    {
        try {
            $fixture = $action->execute($request->toDto());
        } catch (ScheduleConflictException $exception) {
            return back()->withInput()->withErrors(['conflict' => $exception->messages]);
        }

        return redirect()
            ->route('schedule.index', ['week' => $fixture->kickoff_at->toDateString()])
            ->with('toast_success', __('training::messages.matches.created'));
    }

    public function edit(Fixture $fixture, ScheduleFormOptions $options): View
    {
        return view('training::matches.edit', [
            'fixture' => $fixture,
            ...$options->fetch(),
        ]);
    }

    public function update(UpdateFixtureRequest $request, Fixture $fixture, UpdateFixture $action): RedirectResponse
    {
        try {
            $updated = $action->execute($fixture, $request->toDto());
        } catch (ScheduleConflictException $exception) {
            return back()->withInput()->withErrors(['conflict' => $exception->messages]);
        }

        return redirect()
            ->route('schedule.index', ['week' => $updated->kickoff_at->toDateString()])
            ->with('toast_success', __('training::messages.matches.updated'));
    }

    public function cancel(Request $request, Fixture $fixture, CancelFixture $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->execute($fixture, $user->id);

        return redirect()
            ->route('schedule.index', ['week' => $fixture->kickoff_at->toDateString()])
            ->with('toast_success', __('training::messages.matches.cancelled'));
    }
}
