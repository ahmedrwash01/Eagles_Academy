<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Database\Seeders;

use App\Modules\Complaints\Models\ComplaintCategory;
use Illuminate\Database\Seeder;

final class ComplaintCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name_ar' => 'التدريب', 'name_en' => 'Training', 'sort_order' => 1],
            ['name_ar' => 'المدربين', 'name_en' => 'Coaches', 'sort_order' => 2],
            ['name_ar' => 'المدفوعات', 'name_en' => 'Payments', 'sort_order' => 3],
            ['name_ar' => 'الملاعب', 'name_en' => 'Pitches', 'sort_order' => 4],
            ['name_ar' => 'الأطقم', 'name_en' => 'Kits', 'sort_order' => 5],
            ['name_ar' => 'أخرى', 'name_en' => 'Other', 'sort_order' => 6],
        ];

        foreach ($categories as $category) {
            ComplaintCategory::query()->updateOrCreate(
                ['name_en' => $category['name_en']],
                [
                    'name_ar' => $category['name_ar'],
                    'sort_order' => $category['sort_order'],
                ],
            );
        }
    }
}
