<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Controllers;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BranchSwitchController
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user !== null && $user->is_owner, 403);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $branch = Branch::query()->where('is_active', true)->find((int) $validated['branch_id']);
        if ($branch === null) {
            return redirect()->back()->withErrors(['branch' => __('settings::messages.errors.branch_inactive')]);
        }

        $request->session()->put('branch_id', $branch->id);

        return redirect()->back();
    }
}
