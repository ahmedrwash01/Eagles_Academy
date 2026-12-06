<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Notifications;

use App\Modules\Coaches\Models\Coach;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Ratings\Events\RatingReminderRequested;

final class RatingReminderRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'rating_reminder';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 25;
    }

    public function type(): NotificationType
    {
        return NotificationType::Rating;
    }

    public function events(): array
    {
        return [RatingReminderRequested::class];
    }

    public function placeholders(): array
    {
        return ['coach', 'period'];
    }

    public function bypassesToggle(object $event): bool
    {
        return true;
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var RatingReminderRequested $event */
        $coach = Coach::withoutBranchScope()->find($event->coachId);
        if ($coach === null || $coach->user_id === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('user_ids', ['user_ids' => [$coach->user_id]], $coach->branch_id),
            params: ['coach' => $coach->name, 'period' => $event->period],
        );
    }
}
