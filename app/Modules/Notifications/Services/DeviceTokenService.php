<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Models\DeviceToken;

final class DeviceTokenService
{
    public function register(string $ownerType, int $ownerId, string $token, string $platform, string $locale = 'ar'): DeviceToken
    {
        return DeviceToken::query()->updateOrCreate(
            ['token' => $token],
            [
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
                'platform' => $platform,
                'locale' => substr($locale, 0, 2) ?: 'ar',
                'last_seen_at' => now(),
                'revoked_at' => null,
            ],
        );
    }

    public function revoke(string $token): void
    {
        DeviceToken::query()
            ->where('token', $token)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }
}
