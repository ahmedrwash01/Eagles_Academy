<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Actions;

use App\Modules\Ratings\Models\RatingCriterion;

final class CreateCriterion
{
    public function execute(string $nameAr, string $nameEn, int $minScore = 1, int $maxScore = 10): RatingCriterion
    {
        $nextOrder = (int) RatingCriterion::query()->max('sort_order') + 1;

        return RatingCriterion::query()->create([
            'name_ar' => trim($nameAr),
            'name_en' => trim($nameEn),
            'min_score' => $minScore,
            'max_score' => $maxScore,
            'sort_order' => $nextOrder,
        ]);
    }
}
