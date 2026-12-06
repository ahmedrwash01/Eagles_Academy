<?php

declare(strict_types=1);

namespace App\Modules\Players\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Players\Events\PlayerReactivated;

final class PlayerReactivatedRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'player_reactivated';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 13;
    }

    public function type(): NotificationType
    {
        return NotificationType::Account;
    }

    public function events(): array
    {
        return [PlayerReactivated::class];
    }

    public function placeholders(): array
    {
        return ['player'];
    }

    public function build(object $event): NotificationDraft
    {
        /** @var PlayerReactivated $event */
        $p = $event->player;

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$p->id]], $p->branch_id),
            params: ['player' => $p->name],
        );
    }
}
