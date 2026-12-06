<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coach>
 */
final class CoachFactory extends Factory
{
    protected $model = Coach::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'user_id' => null,
            'name' => fake()->name(),
            'phone' => '010'.fake()->numerify('########'),
            'title_ar' => 'مدرب فئات سنية',
            'title_en' => 'Age-group coach',
            'is_on_leave' => false,
            'trains_goalkeepers' => false,
        ];
    }

    public function technicalDirector(): static
    {
        return $this->state(fn (): array => [
            'title_ar' => 'المدير الفني',
            'title_en' => 'Technical director',
        ]);
    }

    public function goalkeeperCoach(): static
    {
        return $this->state(fn (): array => [
            'title_ar' => 'مدرب حراس مرمى',
            'title_en' => 'Goalkeeper coach',
            'trains_goalkeepers' => true,
        ]);
    }

    public function fitnessCoach(): static
    {
        return $this->state(fn (): array => [
            'title_ar' => 'معد بدني',
            'title_en' => 'Fitness coach',
        ]);
    }

    public function juniorCoach(): static
    {
        return $this->state(fn (): array => [
            'title_ar' => 'مدرب البراعم',
            'title_en' => 'Junior age groups coach',
        ]);
    }

    public function ageGroupCoach(): static
    {
        return $this->state(fn (): array => [
            'title_ar' => 'مدرب فئات سنية',
            'title_en' => 'Age-group coach',
        ]);
    }
}
