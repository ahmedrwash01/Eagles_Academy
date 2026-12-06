<?php

declare(strict_types=1);

namespace App\Modules\Training\Queries;

use App\Modules\Training\Models\Fixture;
use Carbon\CarbonInterface;

final class NextFixture
{
    public function upcoming(?CarbonInterface $now = null): ?Fixture
    {
        $reference = $now ?? now();

        return Fixture::query()
            ->notCancelled()
            ->with([
                'team:id,name_ar,name_en',
                'competition:id,name_ar,name_en',
                'pitch:id,name_ar,name_en',
                'lineupUpdater:id,name',
            ])
            ->where('kickoff_at', '>=', $reference)
            ->orderBy('kickoff_at')
            ->first();
    }
}
