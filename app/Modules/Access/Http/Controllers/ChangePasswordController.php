<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Actions\ChangeOwnPassword;
use App\Modules\Access\Http\Requests\ChangePasswordRequest;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ChangePasswordController
{
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('access::account.password', [
            'forced' => (bool) $user->must_change_password,
        ]);
    }

    public function update(ChangePasswordRequest $request, ChangeOwnPassword $action, AccessService $access): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $action->handle($user, (string) $request->validated('password'));

        $pages = $access->accessiblePages($user);
        $firstRoute = $pages !== [] ? $pages[0]->routeName() : 'dashboard.home';

        return redirect()->route($firstRoute)
            ->with('status', __('access::messages.flash.password_changed'));
    }
}
