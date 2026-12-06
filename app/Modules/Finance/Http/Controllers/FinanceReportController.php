<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Access\Models\User;
use App\Modules\Finance\Http\Requests\FinanceRangeRequest;
use App\Modules\Finance\Queries\ExpensesByCategory;
use App\Modules\Finance\Queries\MonthlyBreakdown;
use App\Modules\Finance\Queries\PeriodTotals;
use App\Modules\Finance\Queries\RevenueBySource;
use App\Modules\Finance\Queries\TransactionsQuery;
use Illuminate\Contracts\View\View;

final class FinanceReportController
{
    public function __invoke(
        FinanceRangeRequest $request,
        CurrentBranch $currentBranch,
        PeriodTotals $periodTotals,
        RevenueBySource $revenueBySource,
        ExpensesByCategory $expensesByCategory,
        TransactionsQuery $transactionsQuery,
        MonthlyBreakdown $monthlyBreakdown,
    ): View {
        /** @var User $user */
        $user = request()->user();
        $range = $request->toRange();
        $branchId = $currentBranch->id();
        $branch = $branchId !== null ? Branch::query()->find($branchId) : null;

        return view('finance::report', [
            'range' => $range,
            'branchName' => $branch !== null ? $branch->name : 'Eagles Academy',
            'generatedBy' => $user->name,
            'totals' => $periodTotals->forRange($range),
            'revenueBySource' => $revenueBySource->forRange($range),
            'expensesByCategory' => $expensesByCategory->forRange($range),
            'transactions' => $range->range === 'month' ? $transactionsQuery->allForRange($range) : [],
            'monthlyBreakdown' => $range->range === 'year' ? $monthlyBreakdown->forYear($range->start->year) : [],
        ]);
    }
}
