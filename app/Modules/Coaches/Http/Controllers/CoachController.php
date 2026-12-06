<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Http\Controllers;

use App\Modules\Coaches\Actions\CreateCoach;
use App\Modules\Coaches\Actions\RemoveCoach;
use App\Modules\Coaches\Actions\UpdateCoach;
use App\Modules\Coaches\Exceptions\CoachCannotBeRemoved;
use App\Modules\Coaches\Http\Requests\StoreCoachRequest;
use App\Modules\Coaches\Http\Requests\UpdateCoachRequest;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class CoachController
{
    public function create(): View
    {
        return view('coaches::create');
    }

    public function store(StoreCoachRequest $request, CreateCoach $action): RedirectResponse
    {
        $result = $action->execute($request->toDto());

        $redirect = redirect()
            ->route('coaches.index')
            ->with('toast_success', __('coaches::messages.created', ['name' => $result['coach']->name]));

        if ($result['plainPassword'] !== null) {
            $redirect
                ->with('generated_password', $result['plainPassword'])
                ->with('generated_username', $result['coach']->user?->username);
        }

        return $redirect;
    }

    public function edit(Coach $coach): View
    {
        $coach->load('user:id,username,is_active');

        return view('coaches::edit', ['coach' => $coach]);
    }

    public function update(UpdateCoachRequest $request, Coach $coach, UpdateCoach $action): RedirectResponse
    {
        $updated = $action->execute($coach, $request->toDto());

        return redirect()
            ->route('coaches.index')
            ->with('toast_success', __('coaches::messages.updated', ['name' => $updated->name]));
    }

    public function destroy(Coach $coach, RemoveCoach $action): RedirectResponse
    {
        try {
            $action->execute($coach);
        } catch (CoachCannotBeRemoved $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('coaches.index')
            ->with('toast_success', __('coaches::messages.deleted'));
    }
}
