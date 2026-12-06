<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Database\Factories;

use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Models\RatingCriterion;
use App\Modules\Ratings\Models\RatingScore;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RatingScore> */
final class RatingScoreFactory extends Factory
{
    protected $model = RatingScore::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'rating_id' => Rating::factory(),
            'criterion_id' => RatingCriterion::factory(),
            'score' => 8,
        ];
    }
}
