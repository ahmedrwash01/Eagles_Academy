<?php

declare(strict_types=1);

namespace App\Modules\Players\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Players\Events\PlayerActivated;

final class PlayerActivatedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return PlayerActivated::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof PlayerActivated) {
            return null;
        }

        return new ActivityDraft(
            action: 'players.activated',
            subjectType: 'player',
            subjectId: $event->player->id,
            params: ['name' => $event->player->name],
            linkRoute: 'players.show',
            linkParams: ['player' => $event->player->id],
        );
    }
}
