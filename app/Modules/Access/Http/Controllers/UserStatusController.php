<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Actions\ReactivateUser;
use App\Modules\Access\Actions\SuspendUser;
use App\Modules\Access\Models\User;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UserStatusController
{
    public function suspend(Request $request, User $user, SuspendUser $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($actor, $user);
        } catch (DomainException $e) {
            return redirect()->route('users.index')->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('users.index')
            ->with('status', __('access::messages.flash.suspended', ['name' => $user->name]));
    }

    public function reactivate(Request $request, User $user, ReactivateUser $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($actor, $user);
        } catch (DomainException $e) {
            return redirect()->route('users.index')->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('users.index')
            ->with('status', __('access::messages.flash.reactivated', ['name' => $user->name]));
    }
}
