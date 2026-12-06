<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Database\Seeders;

use App\Modules\Ratings\Models\RatingCriterion;
use Illuminate\Database\Seeder;

final class RatingCriteriaSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['المهارات الفنية', 'Technical skills', 1],
            ['اللياقة البدنية', 'Physical fitness', 2],
            ['الانضباط والالتزام', 'Discipline and commitment', 3],
            ['العمل الجماعي', 'Teamwork', 4],
        ];

        foreach ($defaults as [$nameAr, $nameEn, $order]) {
            RatingCriterion::query()->firstOrCreate(
                ['name_en' => $nameEn],
                [
                    'name_ar' => $nameAr,
                    'min_score' => 1,
                    'max_score' => 10,
                    'sort_order' => $order,
                ],
            );
        }
    }
}
