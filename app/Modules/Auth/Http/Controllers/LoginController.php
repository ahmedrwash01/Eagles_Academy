<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Actions\LoginUser;
use App\Modules\Auth\Http\Requests\LoginRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class LoginController
{
    public function create(): View
    {
        return view('auth::login');
    }

    public function store(LoginRequest $request, LoginUser $action): RedirectResponse
    {
        $action->execute($request);

        return redirect()->intended(route('dashboard.home'));
    }
}
