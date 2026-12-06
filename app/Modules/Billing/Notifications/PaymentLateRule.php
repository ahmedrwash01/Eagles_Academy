<?php

declare(strict_types=1);

namespace App\Modules\Billing\Notifications;

use App\Modules\Billing\Events\LateSubscriptionReminderDue;
use App\Modules\Billing\Events\SubscriptionReminderRequested;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;

final class PaymentLateRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'payment_late';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 2;
    }

    public function type(): NotificationType
    {
        return NotificationType::Payment;
    }

    public function events(): array
    {
        return [SubscriptionReminderRequested::class, LateSubscriptionReminderDue::class];
    }

    public function placeholders(): array
    {
        return ['player', 'amount', 'date'];
    }

    public function bypassesToggle(object $event): bool
    {
        return $event instanceof SubscriptionReminderRequested;
    }

    public function defaultTarget(): array
    {
        return ['type' => 'app_screen', 'value' => 'subscriptions'];
    }

    public function build(object $event): ?NotificationDraft
    {
        if ($event instanceof SubscriptionReminderRequested) {
            $sub = $event->subscription->loadMissing('player:id,name,branch_id');
            $dedupe = null;
        } elseif ($event instanceof LateSubscriptionReminderDue) {
            $sub = Subscription::query()->with('player:id,name,branch_id')->find($event->subscriptionId);
            $dedupe = "payment_late:{$event->subscriptionId}:{$event->bucket}";
        } else {
            return null;
        }

        if ($sub === null || $sub->player === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$sub->player_id]], $sub->player->branch_id),
            params: ['player' => $sub->player->name, 'amount' => (string) $sub->amount, 'date' => $sub->due_on->format('Y-m-d')],
            targetType: 'app_screen',
            targetValue: 'subscriptions',
            dedupeKey: $dedupe,
            subjectType: Subscription::class,
            subjectId: $sub->id,
        );
    }
}
