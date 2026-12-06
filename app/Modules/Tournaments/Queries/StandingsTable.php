<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Queries;

use App\Modules\Academy\Models\Competition;
use App\Modules\Tournaments\Models\CompetitionStanding;
use App\Modules\Tournaments\Support\StandingsRanking;
use Illuminate\Support\Collection;

final class StandingsTable
{
    /** @return Collection<int, CompetitionStanding> */
    public function forCompetition(Competition $competition): Collection
    {
        return StandingsRanking::sort(
            $competition->standings()->with('team:id,name_ar,name_en')->get(),
        );
    }
}
