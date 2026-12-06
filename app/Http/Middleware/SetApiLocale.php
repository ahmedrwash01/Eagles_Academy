<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

final class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = strtolower(trim((string) $request->header('Accept-Language', 'ar')));
        $locale = str_starts_with($header, 'en') ? 'en' : 'ar';

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
