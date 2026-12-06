<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Notifications\Models\AutomaticNotificationSetting;

final class NotificationRuleBridge
{
    public function isEnabled(string $ruleKey): bool
    {
        $setting = AutomaticNotificationSetting::query()->find($ruleKey);

        return $setting !== null ? (bool) $setting->is_enabled : true;
    }

    public function sync(string $ruleKey, bool $enabled, ?int $actorId = null): void
    {
        AutomaticNotificationSetting::query()->updateOrCreate(
            ['key' => $ruleKey],
            [
                'is_enabled' => $enabled,
                'updated_by' => $actorId,
            ],
        );
    }
}
