<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Http\Controllers;

use App\Modules\Coaches\Actions\CreateCoachAccount;
use App\Modules\Coaches\Actions\ResetCoachPassword;
use App\Modules\Coaches\Http\Requests\StoreCoachAccountRequest;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Http\RedirectResponse;

final class CoachAccountController
{
    public function store(StoreCoachAccountRequest $request, Coach $coach, CreateCoachAccount $action): RedirectResponse
    {
        if ($coach->user_id !== null) {
            return back()->with('toast_error', __('coaches::messages.errors.already_has_account'));
        }

        $username = (string) $request->validated('username');
        $password = $action->execute($coach, $username);

        return back()
            ->with('toast_success', __('coaches::messages.account_created'))
            ->with('generated_username', $username)
            ->with('generated_password', $password);
    }

    public function resetPassword(Coach $coach, ResetCoachPassword $action): RedirectResponse
    {
        if ($coach->user === null) {
            return back()->with('toast_error', __('coaches::messages.errors.no_account'));
        }

        $password = $action->execute($coach);

        return back()
            ->with('toast_success', __('coaches::messages.password_reset'))
            ->with('generated_username', $coach->user->username)
            ->with('generated_password', $password);
    }
}
