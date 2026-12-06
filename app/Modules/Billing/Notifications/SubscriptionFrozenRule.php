<?php

declare(strict_types=1);

namespace App\Modules\Billing\Notifications;

use App\Modules\Billing\Events\SubscriptionFrozen;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Players\Models\Player;

final class SubscriptionFrozenRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'subscription_frozen';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 15;
    }

    public function type(): NotificationType
    {
        return NotificationType::Payment;
    }

    public function events(): array
    {
        return [SubscriptionFrozen::class];
    }

    public function placeholders(): array
    {
        return ['player', 'date'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var SubscriptionFrozen $event */
        $player = Player::withoutBranchScope()->find($event->playerId);
        if ($player === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$player->id]], $player->branch_id),
            params: ['player' => $player->name, 'date' => $event->endsOn],
            dedupeKey: "subscription_frozen:{$event->freezeId}",
        );
    }
}
