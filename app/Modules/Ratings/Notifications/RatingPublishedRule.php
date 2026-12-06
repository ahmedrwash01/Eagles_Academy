<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Events\RatingPublished;

final class RatingPublishedRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'rating';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 5;
    }

    public function type(): NotificationType
    {
        return NotificationType::Rating;
    }

    public function events(): array
    {
        return [RatingPublished::class];
    }

    public function placeholders(): array
    {
        return ['player'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var RatingPublished $event */
        $player = Player::withoutBranchScope()->find($event->playerId);
        if ($player === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('players_list', ['player_ids' => [$player->id]], $player->branch_id),
            params: ['player' => $player->name],
            targetType: 'player',
            targetId: $player->id,
            dedupeKey: "rating:{$event->ratingId}",
        );
    }
}
