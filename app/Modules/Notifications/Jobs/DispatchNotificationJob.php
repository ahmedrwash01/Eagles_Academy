<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Jobs;

use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Enums\PushStatus;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AppNotificationRecipient;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class DispatchNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $notificationId,
    ) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(SettingsRepository $settings): void
    {
        $notification = AppNotification::withoutBranchScope()->find($this->notificationId);
        if ($notification === null || in_array($notification->status, [NotificationStatus::Sent, NotificationStatus::Cancelled], true)) {
            return;
        }

        $notification->update(['status' => NotificationStatus::Sending]);

        if (! $settings->bool(SettingKey::PushEnabled)) {
            AppNotificationRecipient::query()
                ->where('notification_id', $notification->id)
                ->where('push_status', PushStatus::Pending->value)
                ->update(['push_status' => PushStatus::Skipped->value, 'delivered_at' => now()]);

            $notification->update(['status' => NotificationStatus::Sent, 'sent_at' => $notification->sent_at ?? now()]);

            return;
        }

        $chunkSize = max(1, (int) config('notifications.chunk_size', 500));

        AppNotificationRecipient::query()
            ->where('notification_id', $notification->id)
            ->where('push_status', PushStatus::Pending->value)
            ->orderBy('id')
            ->chunkById($chunkSize, function ($recipients) use ($notification): void {
                /** @var list<int> $ids */
                $ids = $recipients->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();
                SendPushChunkJob::dispatch($notification->id, $ids);
            });

        $notification->update([
            'status' => NotificationStatus::Sent,
            'sent_at' => $notification->sent_at ?? now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        AppNotification::withoutBranchScope()
            ->whereKey($this->notificationId)
            ->update(['status' => NotificationStatus::Failed->value]);
    }
}
