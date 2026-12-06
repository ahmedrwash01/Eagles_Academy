<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Listeners;

use App\Modules\Academy\Models\Competition;
use App\Modules\Tournaments\Actions\SyncAcademyStandings;
use App\Modules\Training\Events\FixtureResultRecorded;

final class SyncStandingsOnFixtureResult
{
    public function __construct(
        private readonly SyncAcademyStandings $sync,
    ) {}

    public function handle(FixtureResultRecorded $event): void
    {
        if ($event->competitionId === null) {
            return;
        }

        $competition = Competition::query()->find($event->competitionId);
        if ($competition !== null) {
            $this->sync->handle($competition);
        }
    }
}
