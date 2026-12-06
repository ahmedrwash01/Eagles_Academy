<?php

declare(strict_types=1);

namespace App\Modules\Settings\Enums;

enum SettingKey: string
{
    case SubscriptionDueMode = 'subscription_due_mode';
    case SubscriptionDueDay = 'subscription_due_day';
    case GraceDays = 'grace_days';
    case AutoSuspendDays = 'auto_suspend_days';
    case SiblingDiscountPercent = 'sibling_discount_percent';
    case FreezeMaxDays = 'freeze_max_days';
    case FreezesPerSeason = 'freezes_per_season';
    case ReminderDaysBefore = 'reminder_days_before';
    case RemindOnDueDay = 'remind_on_due_day';
    case RenewalGenerateDaysBefore = 'renewal_generate_days_before';
    case SubscriptionFeaturesAr = 'subscription_features_ar';
    case SubscriptionFeaturesEn = 'subscription_features_en';
    case HealthCertificateRequired = 'health_certificate_required';
    case RegistrationMinAge = 'registration_min_age';
    case RegistrationMaxAge = 'registration_max_age';
    case KitSizes = 'kit_sizes';
    case WeekStartsOn = 'week_starts_on';
    case PitchOpenTime = 'pitch_open_time';
    case PitchCloseTime = 'pitch_close_time';
    case DefaultSessionMinutes = 'default_session_minutes';
    case AttendanceLookbackDays = 'attendance_lookback_days';
    case AttendanceReminderAfterMinutes = 'attendance_reminder_after_minutes';
    case RatingDeadlineDay = 'rating_deadline_day';
    case RatingsPublishImmediately = 'ratings_publish_immediately';
    case RatingsShowCoachNote = 'ratings_show_coach_note';
    case SeasonStartMonth = 'season_start_month';
    case TrainingReminderHoursBefore = 'training_reminder_hours_before';
    case LateReminderIntervalDays = 'late_reminder_interval_days';
    case PushEnabled = 'push_enabled';
    case CoachCanPublishLineup = 'coach_can_publish_lineup';
    case AcceptCashAtAcademy = 'accept_cash_at_academy';
    case ProofWindowHours = 'proof_window_hours';
    case ProofMaxAttempts = 'proof_max_attempts';
    case ProofReviewSlaHours = 'proof_review_sla_hours';
    case ActivateOnRegistrationApproval = 'activate_on_registration_approval';
    case ProofRetentionMonths = 'proof_retention_months';
    case SplashImagePath = 'splash_image_path';
    case SplashSentenceAr = 'splash_sentence_ar';
    case SplashSentenceEn = 'splash_sentence_en';
    case AppDefaultLocale = 'app_default_locale';
    case MinAppVersion = 'min_app_version';
    case MaintenanceEnabled = 'maintenance_enabled';
    case MaintenanceMessageAr = 'maintenance_message_ar';
    case MaintenanceMessageEn = 'maintenance_message_en';
    case AboutAppAr = 'about_app_ar';
    case AboutAppEn = 'about_app_en';
    case ActivityRetentionMonths = 'activity_retention_months';

    public function defaultValue(): string
    {
        return match ($this) {
            self::SubscriptionDueMode => 'fixed_day',
            self::SubscriptionDueDay => '15',
            self::GraceDays => '7',
            self::AutoSuspendDays => '14',
            self::SiblingDiscountPercent => '10',
            self::FreezeMaxDays => '30',
            self::FreezesPerSeason => '1',
            self::ReminderDaysBefore => '3',
            self::RemindOnDueDay => '1',
            self::RenewalGenerateDaysBefore => '7',
            self::SubscriptionFeaturesAr => '3 حصص أسبوعياً مع الفريق - متابعة الحضور والتقييم الفني',
            self::SubscriptionFeaturesEn => '3 sessions weekly with the team - attendance and technical rating follow-up',
            self::HealthCertificateRequired => '1',
            self::RegistrationMinAge => '4',
            self::RegistrationMaxAge => '17',
            self::KitSizes => '8,10,11,12,14',
            self::WeekStartsOn => '6',
            self::PitchOpenTime => '10:00',
            self::PitchCloseTime => '22:00',
            self::DefaultSessionMinutes => '90',
            self::AttendanceLookbackDays => '14',
            self::AttendanceReminderAfterMinutes => '60',
            self::RatingDeadlineDay => '28',
            self::RatingsPublishImmediately => '1',
            self::RatingsShowCoachNote => '1',
            self::SeasonStartMonth => '9',
            self::TrainingReminderHoursBefore => '2',
            self::LateReminderIntervalDays => '3',
            self::PushEnabled => '1',
            self::CoachCanPublishLineup => '0',
            self::AcceptCashAtAcademy => '1',
            self::ProofWindowHours => '72',
            self::ProofMaxAttempts => '3',
            self::ProofReviewSlaHours => '24',
            self::ActivateOnRegistrationApproval => '1',
            self::ProofRetentionMonths => '24',
            self::SplashImagePath => '',
            self::SplashSentenceAr => 'طور مهاراتك مع أكاديمية النسور',
            self::SplashSentenceEn => 'Develop your skills with Eagles Academy',
            self::AppDefaultLocale => 'ar',
            self::MinAppVersion => '1.0.0',
            self::MaintenanceEnabled => '0',
            self::MaintenanceMessageAr => '',
            self::MaintenanceMessageEn => '',
            self::AboutAppAr => 'تطبيق أكاديمية النسور الرسمي لمتابعة التدريبات والاشتراكات.',
            self::AboutAppEn => 'Official Eagles Academy app for training and subscriptions.',
            self::ActivityRetentionMonths => '18',
        };
    }
}
