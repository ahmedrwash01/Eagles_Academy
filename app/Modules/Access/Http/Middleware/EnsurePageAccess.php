<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Middleware;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsurePageAccess
{
    public function __construct(
        private AccessService $accessService,
    ) {}

    public function handle(Request $request, Closure $next, string $page): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $pageKey = PageKey::tryFrom($page);

        if ($pageKey === null || ! $this->accessService->canAccess($user, $pageKey)) {
            abort(403);
        }

        return $next($request);
    }
}
