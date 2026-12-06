<?php

declare(strict_types=1);

namespace App\Modules\Billing\Notifications;

use App\Modules\Billing\Events\SubscriptionDueSoon;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;

final class SubscriptionDueRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'subscription_due';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 1;
    }

    public function type(): NotificationType
    {
        return NotificationType::Payment;
    }

    public function events(): array
    {
        return [SubscriptionDueSoon::class];
    }

    public function placeholders(): array
    {
        return ['player', 'amount', 'date'];
    }

    public function defaultTarget(): array
    {
        return ['type' => 'app_screen', 'value' => 'subscriptions'];
    }

    public function bodyKey(object $event): string
    {
        /** @var SubscriptionDueSoon $event */
        return $event->kind === 'due_today'
            ? 'notifications::rules.subscription_due.body_today'
            : 'notifications::rules.subscription_due.body_before';
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var SubscriptionDueSoon $event */
        $sub = Subscription::query()->with('player:id,name,branch_id')->find($event->subscriptionId);
        if ($sub === null || $sub->player === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$sub->player_id]], $sub->player->branch_id),
            params: ['player' => $sub->player->name, 'amount' => (string) $sub->amount, 'date' => $sub->due_on->format('Y-m-d')],
            targetType: 'app_screen',
            targetValue: 'subscriptions',
            dedupeKey: "subscription_due:{$sub->id}:{$event->kind}",
            subjectType: Subscription::class,
            subjectId: $sub->id,
        );
    }
}
