<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Database\Factories;

use App\Modules\Complaints\Models\ComplaintCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ComplaintCategory> */
final class ComplaintCategoryFactory extends Factory
{
    protected $model = ComplaintCategory::class;

    public function definition(): array
    {
        return [
            'name_ar' => 'تصنيف '.$this->faker->unique()->numberBetween(1, 9999),
            'name_en' => 'Category '.$this->faker->unique()->word(),
            'sort_order' => 1,
            'archived_at' => null,
        ];
    }
}
