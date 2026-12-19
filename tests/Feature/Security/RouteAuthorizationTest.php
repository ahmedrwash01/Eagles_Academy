<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

it('protects every application route with auth and page middleware or explicit allowlist', function (): void {
    $allowlistedNames = [
        'auth.login',
        'auth.login.store',
        'auth.logout',
        'shared.locale.switch',
        'branch.switch',
        'account.password.edit',
        'account.password.update',
        'shared.design-system',
        'app.health',
        'public.home',
        'public.about',
        'public.programs',
        'public.news',
        'public.register',
        'public.register.store',
        'public.policy',
    ];

    $publicApiUris = [
        'sanctum/csrf-cookie',
        'api/v1/health',
        'api/v1/app/config',
        'api/v1/auth/login',
        'api/v1/auth/register',
        'api/v1/auth/password/forgot',
        'api/v1/auth/password/reset',
        'api/v1/academy/banners',
        'api/v1/academy/banners/{id}/click',
        'api/v1/academy/news',
        'api/v1/academy/news/{id}',
        'api/v1/academy/trips',
        'api/v1/academy/tournaments',
        'api/v1/academy/info/articles/{slug}',
        'api/v1/academy/info/achievements',
        'api/v1/academy/info/first-team',
        'api/v1/academy/info/pitches',
        'api/v1/academy/info/programs',
        'api/v1/academy/info/partners/{kind}',
        'api/v1/academy/info/contact',
        'api/v1/academy/info/events',
    ];

    $violations = [];

    foreach (Route::getRoutes() as $route) {
        $uri = $route->uri();
        if (in_array($uri, ['up', 'storage/{path}', ...$publicApiUris], true) || str_starts_with($uri, '_ignition')) {
            continue;
        }

        $middleware = $route->gatherMiddleware();

        if (str_starts_with($uri, 'api/')) {
            if (! in_array('auth:sanctum', $middleware, true)) {
                $violations[] = "({$uri}) missing auth:sanctum";
            }

            continue;
        }

        $name = (string) ($route->getName() ?? '');
        if (in_array($name, $allowlistedNames, true)) {
            continue;
        }

        $hasAuth = in_array('auth', $middleware, true);
        $hasPage = collect($middleware)->contains(static fn (string $m): bool => str_starts_with($m, 'page:'));

        if (! $hasAuth || ! $hasPage) {
            $violations[] = "{$name} ({$uri}) missing auth or page:<key>";
        }
    }

    expect($violations)->toBe([]);
});

it('applies security headers to web responses', function (): void {
    $this->get(route('auth.login'))
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy-Report-Only');
});
