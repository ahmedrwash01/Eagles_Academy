<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Jobs\DispatchNotificationJob;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Services\NotificationFactory;
use Illuminate\Support\Carbon;

final class SendNotification
{
    public function __construct(
        private readonly NotificationFactory $factory,
    ) {}

    /** @param array<string, mixed> $attributes */
    public function handle(
        NotificationType $type,
        AudienceSpec $audience,
        array $attributes,
        ?Carbon $scheduledAt = null,
    ): AppNotification {
        $dedupeKey = $attributes['dedupe_key'] ?? null;
        if (is_string($dedupeKey) && $dedupeKey !== '') {
            $existing = AppNotification::withoutBranchScope()->where('dedupe_key', $dedupeKey)->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        $isScheduled = $scheduledAt !== null && $scheduledAt->isFuture();

        $notification = $this->factory->create(
            kind: 'manual',
            type: $type,
            audience: $audience,
            attributes: $attributes,
            status: $isScheduled ? NotificationStatus::Scheduled : NotificationStatus::Queued,
            scheduledAt: $isScheduled ? $scheduledAt : null,
        );

        if (! $isScheduled) {
            DispatchNotificationJob::dispatch($notification->id);
        }

        return $notification;
    }
}
