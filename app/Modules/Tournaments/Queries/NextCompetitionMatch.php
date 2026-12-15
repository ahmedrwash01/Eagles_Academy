<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Queries;

use App\Modules\Academy\Models\Competition;
use App\Modules\Training\Models\Fixture;

final class NextCompetitionMatch
{
    public function forCompetition(Competition $competition): ?Fixture
    {
        return Fixture::withoutBranchScope()
            ->where('competition_id', $competition->id)
            ->whereNull('cancelled_at')
            ->where('kickoff_at', '>=', now())
            ->with(['team:id,name_ar,name_en', 'opponentTeam:id,name_ar,name_en', 'pitch:id,name_ar,name_en'])
            ->orderBy('kickoff_at')
            ->first();
    }
}
