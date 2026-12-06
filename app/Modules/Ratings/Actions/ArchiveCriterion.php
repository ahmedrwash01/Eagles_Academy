<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Actions;

use App\Modules\Ratings\Models\RatingCriterion;

final class ArchiveCriterion
{
    public function execute(RatingCriterion $criterion): void
    {
        if ($criterion->scores()->exists()) {
            $criterion->update(['archived_at' => now()]);

            return;
        }

        $criterion->delete();
    }
}
