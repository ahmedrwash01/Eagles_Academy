<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\ExpenseCategory;

final class UpdateExpenseCategory
{
    public function execute(ExpenseCategory $category, string $nameAr, ?string $nameEn = null): ExpenseCategory
    {
        $ar = trim($nameAr);
        $en = $nameEn !== null && trim($nameEn) !== '' ? trim($nameEn) : $ar;

        $category->forceFill([
            'name_ar' => $ar,
            'name_en' => $en,
        ])->save();

        return $category->refresh();
    }
}
