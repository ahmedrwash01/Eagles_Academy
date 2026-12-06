<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Lineup\Events\LineupPublished;

final class LineupPublishedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return LineupPublished::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof LineupPublished) {
            return null;
        }

        return new ActivityDraft(
            action: 'lineup.published',
            subjectType: 'fixture',
            subjectId: $event->fixtureId,
            params: ['id' => $event->fixtureId],
            linkRoute: 'lineup.index',
        );
    }
}
