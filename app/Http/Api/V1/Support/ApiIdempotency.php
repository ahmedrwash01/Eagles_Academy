<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class ApiIdempotency
{
    public static function recall(Request $request, string $scope): ?JsonResponse
    {
        $key = trim((string) $request->header('Idempotency-Key', ''));
        if ($key === '') {
            return null;
        }

        $actor = ApiActor::resolve($request);
        $actorId = $actor !== null ? $actor::class.':'.$actor->getKey() : (string) $request->ip();

        /** @var array{status: int, body: array<string, mixed>}|null $cached */
        $cached = Cache::get("api_idem:{$actorId}:{$scope}:{$key}");
        if ($cached === null) {
            return null;
        }

        return response()->json($cached['body'], $cached['status']);
    }

    /** @param array<string, mixed> $body */
    public static function store(Request $request, string $scope, array $body, int $status = 200): void
    {
        $key = trim((string) $request->header('Idempotency-Key', ''));
        if ($key === '') {
            return;
        }

        $actor = ApiActor::resolve($request);
        $actorId = $actor !== null ? $actor::class.':'.$actor->getKey() : (string) $request->ip();

        Cache::put("api_idem:{$actorId}:{$scope}:{$key}", [
            'status' => $status,
            'body' => $body,
        ], now()->addMinutes(15));
    }
}
