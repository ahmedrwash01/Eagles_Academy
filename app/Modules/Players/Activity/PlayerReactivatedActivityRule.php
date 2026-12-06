<?php

declare(strict_types=1);

namespace App\Modules\Players\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Players\Events\PlayerReactivated;

final class PlayerReactivatedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return PlayerReactivated::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof PlayerReactivated) {
            return null;
        }

        return new ActivityDraft(
            action: 'players.reactivated',
            subjectType: 'player',
            subjectId: $event->player->id,
            params: ['name' => $event->player->name],
            linkRoute: 'players.show',
            linkParams: ['player' => $event->player->id],
        );
    }
}
