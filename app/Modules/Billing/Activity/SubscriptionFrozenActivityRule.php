<?php

declare(strict_types=1);

namespace App\Modules\Billing\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Billing\Events\SubscriptionFrozen;
use App\Modules\Players\Models\Player;

final class SubscriptionFrozenActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return SubscriptionFrozen::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof SubscriptionFrozen) {
            return null;
        }

        $player = Player::query()->find($event->playerId);

        return new ActivityDraft(
            action: 'billing.subscription_frozen',
            subjectType: 'subscription',
            subjectId: $event->subscriptionId,
            params: [
                'player' => $player->name ?? ('#'.$event->playerId),
                'ends_on' => $event->endsOn,
            ],
            linkRoute: 'subscriptions.index',
        );
    }
}
