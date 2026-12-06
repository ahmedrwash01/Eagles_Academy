<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Actions;

use App\Modules\Complaints\Models\ComplaintCategory;

final class UpdateComplaintCategory
{
    public function handle(ComplaintCategory $category, string $nameAr, string $nameEn, ?int $sortOrder = null): ComplaintCategory
    {
        $category->update([
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'sort_order' => $sortOrder ?? $category->sort_order,
        ]);

        return $category;
    }
}
