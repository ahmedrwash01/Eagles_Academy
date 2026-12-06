<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Actions\LogoutUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class LogoutController
{
    public function __invoke(Request $request, LogoutUser $action): RedirectResponse
    {
        $action->execute($request);

        return redirect()->route('auth.login');
    }
}
