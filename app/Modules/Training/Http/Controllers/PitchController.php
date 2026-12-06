<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Controllers;

use App\Modules\Training\Actions\CreatePitch;
use App\Modules\Training\Actions\DeletePitch;
use App\Modules\Training\Actions\UpdatePitch;
use App\Modules\Training\Exceptions\PitchCannotBeDeleted;
use App\Modules\Training\Http\Requests\StorePitchRequest;
use App\Modules\Training\Http\Requests\UpdatePitchRequest;
use App\Modules\Training\Models\Pitch;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class PitchController
{
    public function create(): View
    {
        return view('training::pitches.create');
    }

    public function store(StorePitchRequest $request, CreatePitch $action): RedirectResponse
    {
        $pitch = $action->execute($request->toDto());

        return redirect()
            ->route('schedule.index')
            ->with('toast_success', __('training::messages.pitches.created', ['name' => $pitch->name]));
    }

    public function edit(Pitch $pitch): View
    {
        return view('training::pitches.edit', ['pitch' => $pitch]);
    }

    public function update(UpdatePitchRequest $request, Pitch $pitch, UpdatePitch $action): RedirectResponse
    {
        $updated = $action->execute($pitch, $request->toDto());

        return redirect()
            ->route('schedule.index')
            ->with('toast_success', __('training::messages.pitches.updated', ['name' => $updated->name]));
    }

    public function destroy(Pitch $pitch, DeletePitch $action): RedirectResponse
    {
        try {
            $action->execute($pitch);
        } catch (PitchCannotBeDeleted $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('schedule.index')
            ->with('toast_success', __('training::messages.pitches.deleted'));
    }
}
