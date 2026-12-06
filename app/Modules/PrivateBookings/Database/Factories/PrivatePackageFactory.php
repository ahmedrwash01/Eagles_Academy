<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Database\Factories;

use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PrivatePackage> */
final class PrivatePackageFactory extends Factory
{
    protected $model = PrivatePackage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'location' => PrivateLocation::InPitch,
            'sessions_count' => fake()->unique()->numberBetween(1, 99),
            'price' => '1100.00',
            'is_active' => true,
        ];
    }
}
