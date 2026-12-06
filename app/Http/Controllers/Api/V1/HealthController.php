<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

final class HealthController
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            return response()->json([
                'data' => [
                    'status' => 'ok',
                    'database' => 'ok',
                    'timestamp' => now('Africa/Cairo')->toIso8601String(),
                ],
            ]);
        } catch (Throwable) {
            return response()->json([
                'message' => __('Service unavailable.'),
            ], 503);
        }
    }
}
