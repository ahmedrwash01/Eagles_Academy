<?php

declare(strict_types=1);

namespace App\Modules\Academy\Actions;

use App\Modules\Academy\Exceptions\TeamCannotBeDeleted;
use App\Modules\Academy\Models\Team;

final class DeleteTeam
{
    public function execute(Team $team): void
    {
        if ($team->players()->exists()) {
            throw TeamCannotBeDeleted::hasPlayers();
        }

        if ($team->sessions()->where('ends_at', '>=', now())->exists()) {
            throw TeamCannotBeDeleted::hasFutureSessions();
        }

        if ($team->fixtures()->where('kickoff_at', '>=', now())->exists()) {
            throw TeamCannotBeDeleted::hasFutureFixtures();
        }

        $team->delete();
    }
}
