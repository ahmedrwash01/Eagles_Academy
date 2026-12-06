<?php

declare(strict_types=1);

namespace App\Modules\Academy\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
final class TeamFactory extends Factory
{
    protected $model = Team::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $ageMin = fake()->randomElement([8, 10, 12, 14, 16]);

        return [
            'branch_id' => Branch::factory(),
            'coach_id' => Coach::factory(),
            'name_ar' => 'فريق تحت '.($ageMin + 2).' سنة',
            'name_en' => 'U-'.($ageMin + 2).' Squad',
            'birth_year' => (int) date('Y') - ($ageMin + 1),
            'age_min' => $ageMin,
            'age_max' => $ageMin + 2,
        ];
    }
}
