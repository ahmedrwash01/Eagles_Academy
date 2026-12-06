<?php

declare(strict_types=1);

namespace App\Modules\Players\Database\Factories;

use App\Modules\Players\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
final class GuardianFactory extends Factory
{
    protected $model = Guardian::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '010'.fake()->numerify('########'),
            'address' => 'Obour City, District 5',
            'password' => null,
            'must_change_password' => false,
        ];
    }
}
