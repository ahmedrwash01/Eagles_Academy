<?php

declare(strict_types=1);

namespace App\Modules\Players\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Players\Events\PlayerSuspended;

final class PlayerSuspendedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return PlayerSuspended::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof PlayerSuspended) {
            return null;
        }

        return new ActivityDraft(
            action: 'players.suspended',
            subjectType: 'player',
            subjectId: $event->player->id,
            params: ['name' => $event->player->name],
            linkRoute: 'players.show',
            linkParams: ['player' => $event->player->id],
        );
    }
}
