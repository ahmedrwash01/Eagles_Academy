<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Database\Factories;

use App\Modules\Ratings\Models\RatingCriterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RatingCriterion> */
final class RatingCriterionFactory extends Factory
{
    protected $model = RatingCriterion::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name_ar' => 'معيار تقييم',
            'name_en' => 'Rating criterion',
            'min_score' => 1,
            'max_score' => 10,
            'sort_order' => 1,
            'archived_at' => null,
        ];
    }
}
