<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Enums\PushStatus;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AppNotificationRecipient;
use App\Modules\Notifications\Models\DeviceToken;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Collection;

final class DemoNotificationsSeeder
{
    /** @param Collection<int, Team> $teams */
    public function seed(Branch $branch, User $owner, Collection $teams): void
    {
        $guardians = Guardian::query()->orderBy('id')->limit(20)->get();
        $players = Player::withoutBranchScope()->where('branch_id', $branch->id)->orderBy('id')->limit(20)->get();

        foreach ($guardians->take(5) as $idx => $guardian) {
            DeviceToken::query()->firstOrCreate(
                ['token' => "demo-fcm-guardian-{$guardian->id}"],
                [
                    'owner_type' => 'guardian',
                    'owner_id' => $guardian->id,
                    'platform' => $idx % 2 === 0 ? 'android' : 'ios',
                    'locale' => 'ar',
                    'last_seen_at' => now(),
                ],
            );
        }

        $team = $teams->first();
        /** @var list<array{0: string, 1: string|null, 2: NotificationType, 3: string, 4: string, 5: string, 6: array{key: string, params: array<string, mixed>}, 7: int|null, 8: int, 9: NotificationStatus, 10: int, 11: int}> $entries */
        $entries = [
            ['manual', null, NotificationType::Schedule, 'إعلان جدول التدريبات الشتوي', 'Winter Training Schedule Announcement', 'تم اعتماد مواعيد التدريب الشتوية لجميع الفرق.', ['key' => 'notifications::messages.audience_labels.all', 'params' => ['count' => 38]], $owner->id, 18, NotificationStatus::Sent, 18, 15],
            ['automatic', 'subscription_due', NotificationType::Payment, 'تذكير بموعد الاشتراك', 'Subscription due reminder', 'اشتراك اللاعب مستحق خلال 3 أيام.', ['key' => 'notifications::messages.audience_labels.parents', 'params' => ['count' => 20]], null, 20, NotificationStatus::Sent, 20, 14],
            ['automatic', 'lineup', NotificationType::Lineup, 'إعلان التشكيل', 'Lineup published', 'تم إعلان تشكيل المباراة القادمة.', ['key' => 'notifications::messages.audience_labels.team', 'params' => ['team' => $team !== null ? $team->name : '2014', 'count' => 16]], null, 16, NotificationStatus::Sent, 16, 13],
            ['automatic', 'absence', NotificationType::Attendance, 'تسجيل غياب', 'Absence registration', 'تم تسجيل غياب اللاعب عن الحصة التدريبية.', ['key' => 'notifications::messages.audience_labels.parents', 'params' => ['count' => 3]], null, 3, NotificationStatus::Sent, 3, 3],
            ['automatic', 'trip_open', NotificationType::Trip, 'فتح التسجيل في رحلة', 'Trip registration opens', 'فتح باب التسجيل في رحلة العين السخنة.', ['key' => 'notifications::messages.audience_labels.parents', 'params' => ['count' => 20]], null, 20, NotificationStatus::Sent, 20, 16],
            ['automatic', 'complaint_reply', NotificationType::Complaint, 'رد على الشكوى', 'Complaint reply', 'تم الرد على رسالتكم رقم NS-0412-0001.', ['key' => 'notifications::messages.audience_labels.parents', 'params' => ['count' => 1]], null, 1, NotificationStatus::Sent, 1, 1],
            ['manual', null, NotificationType::General, 'تذكير باجتماع أولياء الأمور', 'Parents Meeting Reminder', 'يسعدنا حضوركم يوم السبت الساعة 6 مساءً.', ['key' => 'notifications::messages.audience_labels.parents', 'params' => ['count' => 20]], $owner->id, 20, NotificationStatus::Scheduled, 0, 0],
        ];

        foreach ($entries as $idx => [$kind, $ruleKey, $type, $titleAr, $titleEn, $bodyAr, $audLabel, $createdBy, $count, $status, $delivered, $read]) {
            $notification = AppNotification::query()->create([
                'branch_id' => $branch->id,
                'kind' => $kind,
                'rule_key' => $ruleKey,
                'type' => $type,
                'title_ar' => $titleAr,
                'title_en' => $titleEn,
                'body_ar' => $bodyAr,
                'body_en' => $titleEn,
                'target_type' => 'app_screen',
                'target_value' => 'notifications',
                'audience_type' => 'parents',
                'audience_label' => $audLabel,
                'status' => $status,
                'scheduled_at' => $status === NotificationStatus::Scheduled ? now()->addDays(2) : null,
                'sent_at' => $status === NotificationStatus::Sent ? now()->subHours(6 + ($idx * 5)) : null,
                'recipients_count' => $count,
                'created_by' => $createdBy,
            ]);

            $recCount = min($count, $guardians->count());
            for ($i = 0; $i < $recCount; $i++) {
                $isRead = $i < $read;
                $isDel = $i < $delivered;
                AppNotificationRecipient::query()->create([
                    'notification_id' => $notification->id,
                    'recipient_type' => 'guardian',
                    'recipient_id' => $guardians[$i]->id,
                    'locale' => 'ar',
                    'push_status' => $status === NotificationStatus::Scheduled ? PushStatus::Pending : ($isDel ? PushStatus::Sent : PushStatus::Skipped),
                    'delivered_at' => $isDel ? now()->subHours(5) : null,
                    'read_at' => $isRead ? now()->subHours(3) : null,
                ]);
            }
        }
    }
}
