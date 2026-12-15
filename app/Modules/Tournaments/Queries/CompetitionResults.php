<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Queries;

use App\Modules\Academy\Models\Competition;
use App\Modules\Training\Models\Fixture;
use Illuminate\Database\Eloquent\Collection;

final class CompetitionResults
{
    /** @return Collection<int, Fixture> */
    public function forCompetition(Competition $competition): Collection
    {
        return Fixture::withoutBranchScope()
            ->where('competition_id', $competition->id)
            ->with(['team:id,name_ar,name_en', 'opponentTeam:id,name_ar,name_en', 'pitch:id,name_ar,name_en'])
            ->orderByDesc('kickoff_at')
            ->get();
    }
}
