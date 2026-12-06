<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Notifications;

use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Events\PlayerMarkedAbsent;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Players\Models\Player;

final class AbsenceRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'absence';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 4;
    }

    public function type(): NotificationType
    {
        return NotificationType::Attendance;
    }

    public function events(): array
    {
        return [PlayerMarkedAbsent::class];
    }

    public function placeholders(): array
    {
        return ['player'];
    }

    public function bodyKey(object $event): string
    {
        /** @var PlayerMarkedAbsent $event */
        return $event->status === AttendanceStatus::Excused
            ? 'notifications::rules.absence.body_excused'
            : 'notifications::rules.absence.body_absent';
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var PlayerMarkedAbsent $event */
        $player = Player::withoutBranchScope()->find($event->playerId);
        if ($player === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$player->id]], $player->branch_id),
            params: ['player' => $player->name],
            targetType: 'player',
            targetId: $player->id,
            dedupeKey: "absence:{$event->attendableType}:{$event->attendableId}:{$player->id}:{$event->status->value}",
        );
    }
}
