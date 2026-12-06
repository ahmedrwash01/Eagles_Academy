<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Database\Factories;

use App\Modules\AcademyPages\Models\AcademySection;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AcademySection> */
final class AcademySectionFactory extends Factory
{
    protected $model = AcademySection::class;

    public function definition(): array
    {
        return [
            'key' => 'section_'.$this->faker->unique()->numberBetween(1, 9999),
            'title_ar' => 'قسم تجريبي',
            'title_en' => 'Demo Section',
            'description_ar' => 'وصف القسم',
            'description_en' => 'Section description',
            'body_ar' => 'محتوى القسم',
            'body_en' => 'Section body',
            'cta_kind' => 'none',
            'cta_value' => null,
            'is_visible' => true,
            'updated_by' => null,
        ];
    }
}
