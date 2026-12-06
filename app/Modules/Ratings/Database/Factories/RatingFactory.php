<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Shared\Enums\RecordedVia;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Rating> */
final class RatingFactory extends Factory
{
    protected $model = Rating::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'player_id' => Player::factory(),
            'coach_id' => Coach::factory(),
            'period' => now()->startOfMonth()->toDateString(),
            'average' => '8.5',
            'note' => null,
            'recorded_via' => RecordedVia::Dashboard,
            'updated_by' => null,
            'published_at' => now(),
        ];
    }
}
