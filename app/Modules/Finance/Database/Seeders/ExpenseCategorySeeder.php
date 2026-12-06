<?php

declare(strict_types=1);

namespace App\Modules\Finance\Database\Seeders;

use App\Modules\Finance\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

final class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name_ar' => 'رواتب المدربين', 'name_en' => 'Coach Salaries'],
            ['name_ar' => 'إيجار الملاعب', 'name_en' => 'Pitch Rent'],
            ['name_ar' => 'أطقم ومعدات', 'name_en' => 'Kits & Equipment'],
            ['name_ar' => 'مرافق وصيانة', 'name_en' => 'Utilities & Maintenance'],
            ['name_ar' => 'تسويق وإعلانات', 'name_en' => 'Marketing & Ads'],
        ];

        foreach ($categories as $category) {
            ExpenseCategory::query()->updateOrCreate(
                ['name_en' => $category['name_en']],
                ['name_ar' => $category['name_ar']],
            );
        }
    }
}
