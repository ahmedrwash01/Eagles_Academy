<?php

declare(strict_types=1);

namespace App\Modules\Access\Database\Factories;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => null,
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => 'password',
            'job_title' => 'Staff',
            'phone' => '010'.fake()->numerify('########'),
            'is_owner' => false,
            'is_active' => true,
            'must_change_password' => false,
        ];
    }
}
