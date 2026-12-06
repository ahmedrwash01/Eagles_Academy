<?php

declare(strict_types=1);

namespace App\Modules\Trips\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Trips\Events\TripCancelled;
use App\Modules\Trips\Models\Trip;

final class TripCancelledRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'trip_cancelled';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 23;
    }

    public function type(): NotificationType
    {
        return NotificationType::Trip;
    }

    public function events(): array
    {
        return [TripCancelled::class];
    }

    public function placeholders(): array
    {
        return ['trip'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var TripCancelled $event */
        $trip = Trip::withoutBranchScope()->find($event->tripId);
        if ($trip === null || $event->playerIds === []) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => $event->playerIds], $trip->branch_id),
            params: ['trip' => $trip->title],
            dedupeKey: "trip_cancelled:{$trip->id}",
        );
    }
}
