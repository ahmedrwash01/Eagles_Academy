<?php

declare(strict_types=1);

namespace App\Modules\Players\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\Position;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Player>
 */
final class PlayerFactory extends Factory
{
    protected $model = Player::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'guardian_id' => Guardian::factory(),
            'team_id' => null,
            'name' => fake()->name(),
            'birth_date' => now()->subYears(fake()->numberBetween(8, 17))->toDateString(),
            'position' => fake()->randomElement(Position::cases()),
            'jersey_number' => null,
            'kit_size' => fake()->randomElement([8, 10, 11, 12, 14]),
            'status' => PlayerStatus::Active,
            'registered_via' => RegistrationSource::App,
            'health_certificate_path' => null,
            'health_certificate_expires_on' => null,
            'health_certificate_uploaded_at' => null,
            'health_certificate_reviewed_at' => null,
            'health_certificate_reviewed_by' => null,
            'health_certificate_update_requested_at' => null,
            'joined_at' => now()->subMonths(2),
            'activated_at' => now()->subMonths(2),
            'rejected_at' => null,
            'rejection_reason' => null,
            'suspension_reason' => null,
        ];
    }

    public function pending(): self
    {
        return $this->state(fn (): array => [
            'status' => PlayerStatus::Pending,
            'activated_at' => null,
            'joined_at' => null,
        ]);
    }
}
