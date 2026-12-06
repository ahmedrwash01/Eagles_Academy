<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Finance\DTOs\FinanceRange;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use Illuminate\Support\Collection;

final class CategoryTotals
{
    /**
     * @return Collection<int, array{category: ExpenseCategory, total: float}>
     */
    public function forRange(FinanceRange $range): Collection
    {
        $sums = Expense::query()
            ->selectRaw('expense_category_id, SUM(amount) as total')
            ->whereDate('spent_on', '>=', $range->start->toDateString())
            ->whereDate('spent_on', '<=', $range->end->toDateString())
            ->groupBy('expense_category_id')
            ->pluck('total', 'expense_category_id')
            ->all();

        return ExpenseCategory::query()
            ->whereNull('archived_at')
            ->orderBy('id')
            ->get()
            ->map(static fn (ExpenseCategory $cat): array => [
                'category' => $cat,
                'total' => (float) ($sums[$cat->id] ?? 0),
            ]);
    }
}
