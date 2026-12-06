<?php

declare(strict_types=1);

namespace App\Modules\Training\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fixture>
 */
final class FixtureFactory extends Factory
{
    protected $model = Fixture::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'team_id' => Team::factory(),
            'opponent' => 'Wadi Degla U14',
            'competition_id' => Competition::factory(),
            'kickoff_at' => now()->addDays(3)->setTime(16, 0),
            'duration_minutes' => 90,
            'pitch_id' => Pitch::factory(),
            'lineup_status' => LineupStatus::Draft,
            'formation' => '4-3-3',
            'lineup_version' => 0,
            'lineup_updated_at' => now(),
            'lineup_updated_by' => null,
        ];
    }
}
