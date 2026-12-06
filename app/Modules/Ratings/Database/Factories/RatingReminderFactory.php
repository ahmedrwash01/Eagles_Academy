<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Database\Factories;

use App\Modules\Coaches\Models\Coach;
use App\Modules\Ratings\Models\RatingReminder;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RatingReminder> */
final class RatingReminderFactory extends Factory
{
    protected $model = RatingReminder::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'coach_id' => Coach::factory(),
            'period' => now()->startOfMonth()->toDateString(),
            'last_reminded_at' => now(),
        ];
    }
}
