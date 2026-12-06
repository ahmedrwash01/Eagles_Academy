<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Finance\Enums\PaidFrom;
use App\Modules\Finance\Http\Requests\FinanceRangeRequest;
use App\Modules\Finance\Queries\AccountMovementsQuery;
use App\Modules\Finance\Queries\CategoryTotals;
use App\Modules\Finance\Queries\ExpensesByCategory;
use App\Modules\Finance\Queries\PeriodTotals;
use App\Modules\Finance\Queries\RevenueBySource;
use App\Modules\Finance\Queries\TransactionsQuery;
use App\Modules\Finance\Services\CashboxLedger;
use Illuminate\Contracts\View\View;

final class FinancePageController
{
    public function __invoke(
        FinanceRangeRequest $request,
        CurrentBranch $currentBranch,
        PeriodTotals $periodTotals,
        CashboxLedger $cashbox,
        CategoryTotals $categoryTotals,
        RevenueBySource $revenueBySource,
        ExpensesByCategory $expensesByCategory,
        TransactionsQuery $transactionsQuery,
        AccountMovementsQuery $accountMovements,
    ): View {
        $range = $request->toRange();
        $tab = $request->string('tab')->toString() ?: 'all';
        if (! in_array($tab, ['all', 'revenue', 'expenses'], true)) {
            $tab = 'all';
        }

        $branchId = $currentBranch->id();
        $categories = $categoryTotals->forRange($range);
        $tx = $transactionsQuery->fetch($range, $tab, 15);

        return view('finance::index', [
            'range' => $range,
            'tab' => $tab,
            'totals' => $periodTotals->forRange($range),
            'cashboxBalance' => $cashbox->balance($branchId),
            'lastCount' => $cashbox->lastCount($branchId),
            'categoryTotals' => $categories,
            'paidFromOptions' => PaidFrom::cases(),
            'paymentAccounts' => PaymentAccount::query()->where('is_active', true)->forBranch($branchId)->orderBy('sort_order')->orderBy('id')->get(),
            'accountMovements' => $accountMovements->forRange($range),
            'revenueBySource' => $revenueBySource->forRange($range),
            'expensesByCategory' => $expensesByCategory->forRange($range),
            'transactions' => $tx['rows'],
            'txCounts' => $tx['counts'],
        ]);
    }
}
