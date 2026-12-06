<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Actions;

use App\Modules\Complaints\Models\ComplaintCategory;

final class CreateComplaintCategory
{
    public function handle(string $nameAr, string $nameEn, int $sortOrder = 0): ComplaintCategory
    {
        return ComplaintCategory::query()->create([
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'sort_order' => $sortOrder > 0
                ? $sortOrder
                : ((int) ComplaintCategory::query()->max('sort_order')) + 1,
        ]);
    }
}
