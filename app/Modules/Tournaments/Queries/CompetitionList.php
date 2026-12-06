<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Queries;

use App\Modules\Academy\Models\Competition;
use Illuminate\Database\Eloquent\Collection;

final class CompetitionList
{
    /** @return Collection<int, Competition> */
    public function all(): Collection
    {
        return Competition::query()
            ->withCount(['teams', 'standings', 'fixtures'])
            ->orderByRaw("case when status = 'active' then 0 else 1 end")
            ->orderByDesc('id')
            ->get();
    }
}
