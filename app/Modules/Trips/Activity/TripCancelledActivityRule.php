<?php

declare(strict_types=1);

namespace App\Modules\Trips\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Trips\Events\TripCancelled;

final class TripCancelledActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return TripCancelled::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof TripCancelled) {
            return null;
        }

        return new ActivityDraft(
            action: 'trips.cancelled',
            subjectType: 'trip',
            subjectId: $event->tripId,
            params: ['id' => $event->tripId],
            linkRoute: 'trips.index',
        );
    }
}
