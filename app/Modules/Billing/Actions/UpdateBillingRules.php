<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;

final readonly class UpdateBillingRules
{
    public function __construct(private SettingsRepository $settings) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): void
    {
        $map = [
            'subscription_due_mode' => SettingKey::SubscriptionDueMode,
            'subscription_due_day' => SettingKey::SubscriptionDueDay,
            'grace_days' => SettingKey::GraceDays,
            'auto_suspend_days' => SettingKey::AutoSuspendDays,
            'sibling_discount_percent' => SettingKey::SiblingDiscountPercent,
            'freeze_max_days' => SettingKey::FreezeMaxDays,
            'freezes_per_season' => SettingKey::FreezesPerSeason,
            'reminder_days_before' => SettingKey::ReminderDaysBefore,
            'remind_on_due_day' => SettingKey::RemindOnDueDay,
        ];

        foreach ($map as $field => $key) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];
            $this->settings->set($key, is_bool($value) ? ($value ? '1' : '0') : (string) $value);
        }
    }
}
