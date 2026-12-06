<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AppNotificationRecipient;
use Illuminate\Support\Collection;

final class InboxRepository
{
    public function unreadCount(string $recipientType, int $recipientId): int
    {
        return AppNotificationRecipient::query()
            ->where('recipient_type', $recipientType)
            ->where('recipient_id', $recipientId)
            ->whereNull('read_at')
            ->count();
    }

    /** @return Collection<int, AppNotificationRecipient> */
    public function latest(string $recipientType, int $recipientId, int $limit = 20): Collection
    {
        return AppNotificationRecipient::query()
            ->with('notification')
            ->where('recipient_type', $recipientType)
            ->where('recipient_id', $recipientId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function markRead(string $recipientType, int $recipientId, AppNotification $notification): void
    {
        AppNotificationRecipient::query()
            ->where('notification_id', $notification->id)
            ->where('recipient_type', $recipientType)
            ->where('recipient_id', $recipientId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function markAllRead(string $recipientType, int $recipientId): int
    {
        return AppNotificationRecipient::query()
            ->where('recipient_type', $recipientType)
            ->where('recipient_id', $recipientId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
