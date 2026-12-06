<?php

declare(strict_types=1);

namespace App\Modules\Players\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Players\Events\PlayerActivated;

final class PlayerActivatedRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'activation';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 7;
    }

    public function type(): NotificationType
    {
        return NotificationType::Account;
    }

    public function events(): array
    {
        return [PlayerActivated::class];
    }

    public function placeholders(): array
    {
        return ['player'];
    }

    public function defaultTarget(): array
    {
        return ['type' => 'app_screen', 'value' => 'profile'];
    }

    public function build(object $event): NotificationDraft
    {
        /** @var PlayerActivated $event */
        $player = $event->player;

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$player->id]], $player->branch_id),
            params: ['player' => $player->name],
            targetType: 'app_screen',
            targetValue: 'profile',
            dedupeKey: "activation:{$player->id}",
        );
    }
}
