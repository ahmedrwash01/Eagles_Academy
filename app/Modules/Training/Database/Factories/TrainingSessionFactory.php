<?php

declare(strict_types=1);

namespace App\Modules\Training\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingSession>
 */
final class TrainingSessionFactory extends Factory
{
    protected $model = TrainingSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addHours(2);

        return [
            'branch_id' => Branch::factory(),
            'team_id' => Team::factory(),
            'coach_id' => Coach::factory(),
            'pitch_id' => Pitch::factory(),
            'player_id' => null,
            'type' => SessionType::Team,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes(90),
        ];
    }
}
