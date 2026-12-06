<?php

declare(strict_types=1);

namespace App\Modules\Shared\Http\Controllers;

use App\Modules\Shared\Services\HealthCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class HealthController
{
    public function __invoke(Request $request, HealthCheckService $health): JsonResponse
    {
        $expected = (string) config('app.health_token', '');
        $provided = (string) ($request->header('X-Health-Token') ?? $request->query('token', ''));

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            abort(403);
        }

        $result = $health->run();

        return response()->json($result, $result['ok'] ? 200 : 503);
    }
}
