<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Actions\ResetUserPassword;
use App\Modules\Access\Models\User;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UserPasswordController
{
    public function __invoke(Request $request, User $user, ResetUserPassword $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $plain = $action->handle($actor, $user);
        } catch (DomainException $e) {
            return redirect()->route('users.index')->withErrors(['password' => $e->getMessage()]);
        }

        return redirect()->route('users.index')->with([
            'status' => __('access::messages.flash.password_reset', ['name' => $user->name]),
            'one_time_password' => $plain,
            'one_time_password_user' => $user->name,
            'one_time_password_username' => $user->username,
        ]);
    }
}
