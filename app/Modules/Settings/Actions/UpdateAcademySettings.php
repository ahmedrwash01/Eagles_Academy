<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Events\SettingsUpdated;
use App\Modules\Settings\Services\NotificationRuleBridge;
use App\Modules\Settings\Services\SettingsRepository;
use DomainException;

final class UpdateAcademySettings
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly NotificationRuleBridge $notifications,
    ) {}

    /** @param array<string, mixed> $input */
    public function handle(array $input, ?int $actorId = null): void
    {
        $acceptCash = ! empty($input[SettingKey::AcceptCashAtAcademy->value]);
        $hasActiveAccount = PaymentAccount::query()->where('is_active', true)->exists();
        if (! $acceptCash && ! $hasActiveAccount) {
            throw new DomainException(__('settings::messages.errors.at_least_one_payment_method'));
        }

        $scalarKeys = [
            SettingKey::SubscriptionDueMode,
            SettingKey::SubscriptionDueDay,
            SettingKey::GraceDays,
            SettingKey::AutoSuspendDays,
            SettingKey::SiblingDiscountPercent,
            SettingKey::FreezeMaxDays,
            SettingKey::FreezesPerSeason,
            SettingKey::ReminderDaysBefore,
            SettingKey::RenewalGenerateDaysBefore,
            SettingKey::PitchOpenTime,
            SettingKey::PitchCloseTime,
            SettingKey::DefaultSessionMinutes,
            SettingKey::AttendanceLookbackDays,
            SettingKey::AttendanceReminderAfterMinutes,
            SettingKey::RatingDeadlineDay,
            SettingKey::WeekStartsOn,
            SettingKey::SeasonStartMonth,
            SettingKey::TrainingReminderHoursBefore,
            SettingKey::LateReminderIntervalDays,
            SettingKey::ActivityRetentionMonths,
            SettingKey::ProofWindowHours,
            SettingKey::ProofMaxAttempts,
            SettingKey::ProofReviewSlaHours,
            SettingKey::ProofRetentionMonths,
        ];

        $boolKeys = [
            SettingKey::RemindOnDueDay,
            SettingKey::HealthCertificateRequired,
            SettingKey::RatingsPublishImmediately,
            SettingKey::RatingsShowCoachNote,
            SettingKey::PushEnabled,
            SettingKey::CoachCanPublishLineup,
            SettingKey::AcceptCashAtAcademy,
            SettingKey::ActivateOnRegistrationApproval,
        ];

        $changed = [];
        foreach ($scalarKeys as $key) {
            if (array_key_exists($key->value, $input)) {
                $this->settings->set($key, (string) $input[$key->value]);
                $changed[] = $key->value;
            }
        }

        foreach ($boolKeys as $key) {
            $this->settings->set($key, ! empty($input[$key->value]));
            $changed[] = $key->value;
        }

        $this->notifications->sync('subscription_due', ! empty($input['notify_subscription_due']), $actorId);
        $this->notifications->sync('absence', ! empty($input['notify_absence']), $actorId);

        SettingsUpdated::dispatch($changed);
    }
}
