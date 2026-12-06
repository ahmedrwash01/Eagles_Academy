<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Models\AppNotification;
use DomainException;

final class CancelScheduledNotification
{
    public function handle(AppNotification $notification): AppNotification
    {
        if ($notification->status !== NotificationStatus::Scheduled) {
            throw new DomainException(__('notifications::messages.errors.only_scheduled_cancellable'));
        }

        $notification->update(['status' => NotificationStatus::Cancelled]);

        return $notification;
    }
}
