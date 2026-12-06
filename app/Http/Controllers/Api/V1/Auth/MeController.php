<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Api\V1\Support\MobileUserPayload;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

final class MeController
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => MobileUserPayload::forAuthenticated($request->user()),
        ]);
    }

    public function logout(Request $request): Response
    {
        $actor = $request->user();

        if ($actor !== null) {
            if ($request->filled('device_token')) {
                Device::query()
                    ->where('owner_type', $actor::class)
                    ->where('owner_id', $actor->getKey())
                    ->where('fcm_token', (string) $request->input('device_token'))
                    ->delete();
            }

            $token = method_exists($actor, 'currentAccessToken')
                ? $actor->currentAccessToken()
                : null;

            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }
        }

        return response()->noContent();
    }
}
