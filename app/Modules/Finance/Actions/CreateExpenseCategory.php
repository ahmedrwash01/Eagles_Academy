<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\ExpenseCategory;

final class CreateExpenseCategory
{
    public function execute(string $nameAr, ?string $nameEn = null): ExpenseCategory
    {
        $ar = trim($nameAr);
        $en = $nameEn !== null && trim($nameEn) !== '' ? trim($nameEn) : $ar;

        return ExpenseCategory::query()->create([
            'name_ar' => $ar,
            'name_en' => $en,
        ]);
    }
}
