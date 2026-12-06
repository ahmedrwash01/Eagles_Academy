<?php

declare(strict_types=1);

namespace App\Modules\Billing\Notifications;

use App\Modules\Billing\Events\SubscriptionUnfrozen;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Players\Models\Player;

final class SubscriptionUnfrozenRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'subscription_unfrozen';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 16;
    }

    public function type(): NotificationType
    {
        return NotificationType::Payment;
    }

    public function events(): array
    {
        return [SubscriptionUnfrozen::class];
    }

    public function placeholders(): array
    {
        return ['player'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var SubscriptionUnfrozen $event */
        $player = Player::withoutBranchScope()->find($event->playerId);
        if ($player === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$player->id]], $player->branch_id),
            params: ['player' => $player->name],
            dedupeKey: "subscription_unfrozen:{$event->freezeId}",
        );
    }
}
