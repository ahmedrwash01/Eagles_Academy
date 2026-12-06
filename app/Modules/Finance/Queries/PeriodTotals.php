<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Finance\DTOs\FinanceRange;
use App\Modules\Finance\Models\Expense;
use App\Modules\Shared\Support\Format;
use Carbon\CarbonInterface;

final class PeriodTotals
{
    /**
     * @return array{
     *     revenue: float,
     *     expenses: float,
     *     net: float,
     *     margin: ?float,
     *     prevRevenue: float,
     *     prevExpenses: float,
     *     prevNet: float,
     *     revenueDelta: ?string,
     *     expensesDelta: ?string,
     *     netDelta: ?string
     * }
     */
    public function forRange(FinanceRange $range): array
    {
        $curr = $this->sums($range->start, $range->end);
        $prev = $this->sums($range->prevStart, $range->prevEnd);
        $margin = $curr['revenue'] > 0 ? round(($curr['net'] / $curr['revenue']) * 100, 1) : null;

        return [
            'revenue' => $curr['revenue'],
            'expenses' => $curr['expenses'],
            'net' => $curr['net'],
            'margin' => $margin,
            'prevRevenue' => $prev['revenue'],
            'prevExpenses' => $prev['expenses'],
            'prevNet' => $prev['net'],
            'revenueDelta' => Format::percentageChange($curr['revenue'], $prev['revenue']),
            'expensesDelta' => Format::percentageChange($curr['expenses'], $prev['expenses']),
            'netDelta' => Format::percentageChange($curr['net'], $prev['net']),
        ];
    }

    /**
     * @return array{revenue: float, expenses: float, net: float}
     */
    public function sums(CarbonInterface $start, CarbonInterface $end): array
    {
        $revenue = (float) Payment::query()
            ->where('status', PaymentStatus::Confirmed)
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        $expenses = (float) Expense::query()
            ->whereDate('spent_on', '>=', $start->toDateString())
            ->whereDate('spent_on', '<=', $end->toDateString())
            ->sum('amount');

        return [
            'revenue' => $revenue,
            'expenses' => $expenses,
            'net' => $revenue - $expenses,
        ];
    }
}
