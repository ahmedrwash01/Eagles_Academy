<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Database\Factories;

use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AcademyItem> */
final class AcademyItemFactory extends Factory
{
    protected $model = AcademyItem::class;

    public function definition(): array
    {
        return [
            'section_id' => AcademySection::factory(),
            'sort_order' => 1,
            'title_ar' => 'عنصر تجريبي',
            'title_en' => 'Demo Item',
            'subtitle_ar' => null,
            'subtitle_en' => null,
            'image_path' => null,
            'data' => [],
            'updated_by' => null,
        ];
    }
}
