<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Actions;

use App\Modules\Ratings\Models\RatingCriterion;

final class UpdateCriterion
{
    public function execute(RatingCriterion $criterion, string $nameAr, string $nameEn): RatingCriterion
    {
        $criterion->update([
            'name_ar' => trim($nameAr),
            'name_en' => trim($nameEn),
        ]);

        return $criterion->refresh();
    }
}
