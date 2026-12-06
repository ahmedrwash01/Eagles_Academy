<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;

final class DeleteExpenseCategory
{
    public function execute(ExpenseCategory $category): bool
    {
        $used = Expense::withoutBranchScope()
            ->withTrashed()
            ->where('expense_category_id', $category->id)
            ->exists();

        if ($used) {
            $category->forceFill(['archived_at' => now()])->save();

            return false;
        }

        $category->delete();

        return true;
    }
}
