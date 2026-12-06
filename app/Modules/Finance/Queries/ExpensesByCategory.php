<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Finance\DTOs\FinanceRange;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;

final class ExpensesByCategory
{
    /**
     * @return list<array{categoryId: int, name: string, amount: float, percent: int, archived: bool}>
     */
    public function forRange(FinanceRange $range): array
    {
        $sums = Expense::query()
            ->selectRaw('expense_category_id, SUM(amount) as total')
            ->whereDate('spent_on', '>=', $range->start->toDateString())
            ->whereDate('spent_on', '<=', $range->end->toDateString())
            ->groupBy('expense_category_id')
            ->orderByDesc('total')
            ->pluck('total', 'expense_category_id')
            ->all();

        if ($sums === []) {
            return [];
        }

        $categories = ExpenseCategory::query()->whereIn('id', array_keys($sums))->get()->keyBy('id');
        $max = max(array_map('floatval', $sums));
        $rows = [];

        foreach ($sums as $catId => $total) {
            $cat = $categories->get((int) $catId);
            if ($cat === null) {
                continue;
            }
            $amount = (float) $total;
            $rows[] = [
                'categoryId' => $cat->id,
                'name' => $cat->name,
                'amount' => $amount,
                'percent' => $max > 0 ? (int) round(($amount / $max) * 100) : 0,
                'archived' => $cat->archived_at !== null,
            ];
        }

        return $rows;
    }
}
