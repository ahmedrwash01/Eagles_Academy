<?php

declare(strict_types=1);

namespace App\Modules\Academy\Database\Factories;

use App\Modules\Academy\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
final class BranchFactory extends Factory
{
    protected $model = Branch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = fake()->city();

        return [
            'name_ar' => 'فرع '.$city,
            'name_en' => $city.' Branch',
            'is_active' => true,
        ];
    }
}
