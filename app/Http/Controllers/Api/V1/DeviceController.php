<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\ApiActor;
use App\Models\Device;
use App\Modules\Notifications\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeviceController
{
    public function store(Request $request): JsonResponse
    {
        $actor = ApiActor::resolve($request);
        abort_if($actor === null, 401, __('Unauthenticated.'));

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', 'in:ios,android'],
            'language' => ['nullable', 'in:ar,en'],
        ]);

        $device = Device::query()->updateOrCreate(
            ['fcm_token' => (string) $validated['token']],
            [
                'owner_type' => $actor->getMorphClass(),
                'owner_id' => (int) $actor->getKey(),
                'platform' => (string) $validated['platform'],
                'language' => (string) ($validated['language'] ?? app()->getLocale()),
                'last_used_at' => now(),
            ],
        );

        DeviceToken::query()->updateOrCreate(
            ['token' => (string) $validated['token']],
            [
                'owner_type' => $actor->getMorphClass(),
                'owner_id' => (int) $actor->getKey(),
                'platform' => (string) $validated['platform'],
                'locale' => (string) ($validated['language'] ?? app()->getLocale()),
                'last_seen_at' => now(),
                'revoked_at' => null,
            ],
        );

        return response()->json([
            'data' => [
                'id' => (string) $device->id,
                'platform' => $device->platform,
                'language' => $device->language,
            ],
        ], 201);
    }

    public function destroy(Request $request, string $token): JsonResponse
    {
        $actor = ApiActor::resolve($request);
        abort_if($actor === null, 401, __('Unauthenticated.'));

        Device::query()
            ->where('owner_type', $actor->getMorphClass())
            ->where('owner_id', $actor->getKey())
            ->where('fcm_token', $token)
            ->delete();

        DeviceToken::query()
            ->where('owner_type', $actor->getMorphClass())
            ->where('owner_id', $actor->getKey())
            ->where('token', $token)
            ->update(['revoked_at' => now()]);

        return response()->json([
            'message' => app()->getLocale() === 'en' ? 'Device token deleted successfully.' : 'تم حذف رمز الجهاز بنجاح.',
        ]);
    }
}
