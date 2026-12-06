<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Enums\PushStatus;
use App\Modules\Notifications\Jobs\DispatchNotificationJob;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AppNotificationRecipient;

final class RetryFailedPushes
{
    public function handle(AppNotification $notification): int
    {
        $updated = AppNotificationRecipient::query()
            ->where('notification_id', $notification->id)
            ->where('push_status', PushStatus::Failed->value)
            ->update(['push_status' => PushStatus::Pending->value, 'push_error' => null]);

        if ($updated > 0) {
            $notification->update(['status' => NotificationStatus::Queued]);
            DispatchNotificationJob::dispatch($notification->id);
        }

        return $updated;
    }
}
