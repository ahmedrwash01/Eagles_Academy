<?php

declare(strict_types=1);

namespace App\Modules\Academy\Actions;

use App\Modules\Academy\Models\Competition;

final class CreateCompetition
{
    public function execute(string $nameAr, string $nameEn): Competition
    {
        return Competition::query()->create([
            'name_ar' => trim($nameAr),
            'name_en' => trim($nameEn),
        ]);
    }
}
