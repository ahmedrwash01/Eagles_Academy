<?php

declare(strict_types=1);

namespace App\Modules\Trips\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Trips\Events\TripRegistrationOpened;
use App\Modules\Trips\Models\Trip;

final class TripOpenRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'trip_open';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 9;
    }

    public function type(): NotificationType
    {
        return NotificationType::Trip;
    }

    public function events(): array
    {
        return [TripRegistrationOpened::class];
    }

    public function placeholders(): array
    {
        return ['trip', 'date', 'amount'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var TripRegistrationOpened $event */
        $trip = Trip::withoutBranchScope()->find($event->tripId);
        if ($trip === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('parents', [], $trip->branch_id),
            params: ['trip' => $trip->title, 'date' => $trip->starts_on->format('Y-m-d'), 'amount' => (string) $trip->price],
            targetType: 'trip',
            targetId: $trip->id,
            dedupeKey: "trip_open:{$trip->id}",
        );
    }
}
