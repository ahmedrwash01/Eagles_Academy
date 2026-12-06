<?php

declare(strict_types=1);

namespace App\Modules\Academy\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use Illuminate\Database\Seeder;

final class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::query()->updateOrCreate(
            ['name_en' => 'Obour City'],
            [
                'name_ar' => 'فرع مدينة العبور',
                'is_active' => true,
            ],
        );
    }
}
