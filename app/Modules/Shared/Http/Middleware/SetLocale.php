<?php

declare(strict_types=1);

namespace App\Modules\Shared\Http\Middleware;

use App\Modules\Shared\Support\Locale;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $sessionLocale = $request->session()->get('locale');
        $locale = is_string($sessionLocale) && in_array($sessionLocale, Locale::supported(), true)
            ? $sessionLocale
            : (string) config('app.locale', 'ar');

        App::setLocale($locale);
        Carbon::setLocale($locale);

        View::share('currentLocale', $locale);
        View::share('dir', Locale::direction());

        return $next($request);
    }
}
