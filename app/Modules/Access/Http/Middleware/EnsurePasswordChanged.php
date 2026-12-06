<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->must_change_password) {
            if (! $request->routeIs('account.password.*', 'auth.logout', 'shared.locale.switch')) {
                return redirect()->route('account.password.edit');
            }
        }

        return $next($request);
    }
}
