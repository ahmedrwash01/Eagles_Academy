<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\DTOs\BillingRules;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;

final readonly class BillingRulesProvider
{
    public function __construct(private SettingsRepository $settings) {}

    public function get(): BillingRules
    {
        $dueMode = $this->settings->string(SettingKey::SubscriptionDueMode);
        if (! in_array($dueMode, ['fixed_day', 'registration_date'], true)) {
            $dueMode = 'fixed_day';
        }

        return new BillingRules(
            dueMode: $dueMode,
            dueDay: max(1, min(28, $this->settings->int(SettingKey::SubscriptionDueDay))),
            graceDays: max(0, $this->settings->int(SettingKey::GraceDays)),
            autoSuspendDays: max(1, $this->settings->int(SettingKey::AutoSuspendDays)),
            siblingDiscountPercent: max(0, min(100, $this->settings->int(SettingKey::SiblingDiscountPercent))),
            freezeMaxDays: max(1, $this->settings->int(SettingKey::FreezeMaxDays)),
            freezesPerSeason: max(0, $this->settings->int(SettingKey::FreezesPerSeason)),
            reminderDaysBefore: max(0, $this->settings->int(SettingKey::ReminderDaysBefore)),
            remindOnDueDay: $this->settings->bool(SettingKey::RemindOnDueDay),
            renewalGenerateDaysBefore: max(0, $this->settings->int(SettingKey::RenewalGenerateDaysBefore)),
            seasonStartMonth: max(1, min(12, $this->settings->int(SettingKey::SeasonStartMonth))),
            acceptCashAtAcademy: $this->settings->bool(SettingKey::AcceptCashAtAcademy),
            proofWindowHours: max(1, $this->settings->int(SettingKey::ProofWindowHours)),
            proofMaxAttempts: max(1, $this->settings->int(SettingKey::ProofMaxAttempts)),
            proofReviewSlaHours: max(1, $this->settings->int(SettingKey::ProofReviewSlaHours)),
            activateOnRegistrationApproval: $this->settings->bool(SettingKey::ActivateOnRegistrationApproval),
            proofRetentionMonths: max(1, $this->settings->int(SettingKey::ProofRetentionMonths)),
        );
    }
}
