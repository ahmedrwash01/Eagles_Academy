<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Training\Actions\CancelSession;
use App\Modules\Training\Actions\CreateSession;
use App\Modules\Training\Actions\UpdateSession;
use App\Modules\Training\Exceptions\ScheduleConflictException;
use App\Modules\Training\Http\Requests\StoreSessionRequest;
use App\Modules\Training\Http\Requests\UpdateSessionRequest;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Queries\ScheduleFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SessionController
{
    public function create(Request $request, ScheduleFormOptions $options): View
    {
        return view('training::sessions.create', [
            'prefillDate' => (string) $request->query('date', now()->toDateString()),
            ...$options->fetch(),
        ]);
    }

    public function store(StoreSessionRequest $request, CreateSession $action): RedirectResponse
    {
        try {
            $sessions = $action->execute($request->toDto());
        } catch (ScheduleConflictException $exception) {
            return back()->withInput()->withErrors(['conflict' => $exception->messages]);
        }

        $first = $sessions->first();

        return redirect()
            ->route('schedule.index', ['week' => $first?->starts_at->toDateString()])
            ->with('toast_success', __('training::messages.sessions.created'));
    }

    public function edit(TrainingSession $trainingSession, ScheduleFormOptions $options): View
    {
        return view('training::sessions.edit', [
            'session' => $trainingSession,
            ...$options->fetch(),
        ]);
    }

    public function update(
        UpdateSessionRequest $request,
        TrainingSession $trainingSession,
        UpdateSession $action,
    ): RedirectResponse {
        try {
            $updated = $action->execute($trainingSession, $request->toDto());
        } catch (ScheduleConflictException $exception) {
            return back()->withInput()->withErrors(['conflict' => $exception->messages]);
        }

        return redirect()
            ->route('schedule.index', ['week' => $updated->starts_at->toDateString()])
            ->with('toast_success', __('training::messages.sessions.updated'));
    }

    public function cancel(Request $request, TrainingSession $trainingSession, CancelSession $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->execute($trainingSession, $user->id);

        return redirect()
            ->route('schedule.index', ['week' => $trainingSession->starts_at->toDateString()])
            ->with('toast_success', __('training::messages.sessions.cancelled'));
    }
}
