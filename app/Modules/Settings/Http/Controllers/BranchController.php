<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Controllers;

use App\Modules\Academy\Models\Branch;
use App\Modules\Settings\Actions\SaveBranch;
use App\Modules\Settings\Actions\ToggleBranch;
use App\Modules\Settings\Http\Requests\SaveBranchRequest;
use DomainException;
use Illuminate\Http\RedirectResponse;

final class BranchController
{
    public function store(SaveBranchRequest $request, SaveBranch $action): RedirectResponse
    {
        $action->handle($request->validated());

        return redirect()->route('settings.index')
            ->with('status', __('settings::messages.flash.branch_saved'));
    }

    public function update(SaveBranchRequest $request, Branch $branch, SaveBranch $action): RedirectResponse
    {
        $action->handle($request->validated(), $branch);

        return redirect()->route('settings.index')
            ->with('status', __('settings::messages.flash.branch_saved'));
    }

    public function toggle(Branch $branch, ToggleBranch $action): RedirectResponse
    {
        try {
            $action->handle($branch);
        } catch (DomainException $e) {
            return redirect()->route('settings.index')->withErrors(['branch' => $e->getMessage()]);
        }

        return redirect()->route('settings.index')
            ->with('status', __('settings::messages.flash.branch_toggled'));
    }
}
