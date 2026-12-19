<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Api\V1\Support\ApiActor;
use App\Http\Api\V1\Support\MobileUserPayload;
use App\Models\Device;
use App\Modules\Access\Models\User;
use App\Modules\Notifications\Models\DeviceToken;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class MeController
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => MobileUserPayload::forAuthenticated(ApiActor::resolve($request)),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $actor = ApiActor::resolve($request);

        if ($actor !== null) {
            if ($request->filled('device_token')) {
                Device::query()
                    ->where('owner_type', $actor::class)
                    ->where('owner_id', $actor->getKey())
                    ->where('fcm_token', (string) $request->input('device_token'))
                    ->delete();
            }

            $actor->currentAccessToken()->delete();
        }

        return response()->json([
            'message' => app()->getLocale() === 'en' ? 'Logged out successfully.' : 'تم تسجيل الخروج بنجاح.',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $actor = ApiActor::resolve($request);
        abort_if($actor === null, 401, __('Unauthenticated.'));

        DB::transaction(function () use ($actor): void {
            Device::query()
                ->where('owner_type', $actor->getMorphClass())
                ->where('owner_id', $actor->getKey())
                ->delete();

            DeviceToken::query()
                ->where('owner_type', $actor->getMorphClass())
                ->where('owner_id', $actor->getKey())
                ->update(['revoked_at' => now()]);

            $actor->tokens()->delete();

            if ($actor instanceof Guardian) {
                $actor->forceFill([
                    'name' => 'Deleted Account',
                    'phone' => 'deleted_'.$actor->id.'_'.time(),
                    'password' => null,
                    'must_change_password' => false,
                ])->save();
            } elseif ($actor instanceof Player) {
                $actor->forceFill([
                    'can_login' => false,
                    'player_phone' => null,
                    'player_password' => null,
                ])->save();
            } elseif ($actor instanceof User) {
                $actor->forceFill([
                    'is_active' => false,
                    'password' => Hash::make(Str::random(32)),
                ])->save();
            }
        });

        return response()->json([
            'message' => app()->getLocale() === 'en' ? 'Account deleted successfully.' : 'تم حذف الحساب بنجاح.',
        ]);
    }
}
