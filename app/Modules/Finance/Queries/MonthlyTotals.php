<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Finance\DTOs\FinanceRange;
use App\Modules\Finance\Models\Expense;
use App\Modules\Shared\Support\Locale;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class MonthlyTotals
{
    public function __construct(private PeriodTotals $periodTotals) {}

    /**
     * @return array{revenue: float, expenses: float, net: float, previous_net: float, net_delta: ?string}
     */
    public function currentAndPreviousMonth(): array
    {
        $totals = $this->periodTotals->forRange(FinanceRange::fromInput('month'));

        return [
            'revenue' => $totals['revenue'],
            'expenses' => $totals['expenses'],
            'net' => $totals['net'],
            'previous_net' => $totals['prevNet'],
            'net_delta' => $totals['netDelta'],
        ];
    }

    /**
     * @return list<array{month: string, label: string, revenue: float, expenses: float}>
     */
    public function lastMonths(int $months = 6): array
    {
        $end = CarbonImmutable::now()->endOfMonth();
        $start = $end->startOfMonth()->subMonthsNoOverflow(max(0, $months - 1));
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $revExpr = $isSqlite ? "strftime('%Y-%m', paid_at)" : "DATE_FORMAT(paid_at, '%Y-%m')";
        $expExpr = $isSqlite ? "strftime('%Y-%m', spent_on)" : "DATE_FORMAT(spent_on, '%Y-%m')";

        $revenues = Payment::query()
            ->selectRaw("{$revExpr} as ym, SUM(amount) as total")
            ->where('status', PaymentStatus::Confirmed)
            ->whereBetween('paid_at', [$start, $end])
            ->groupByRaw($revExpr)
            ->pluck('total', 'ym')
            ->all();

        $expenses = Expense::query()
            ->selectRaw("{$expExpr} as ym, SUM(amount) as total")
            ->whereDate('spent_on', '>=', $start->toDateString())
            ->whereDate('spent_on', '<=', $end->toDateString())
            ->groupByRaw($expExpr)
            ->pluck('total', 'ym')
            ->all();

        $result = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $cursor = $end->startOfMonth()->subMonthsNoOverflow($i);
            $ym = $cursor->format('Y-m');
            $result[] = [
                'month' => $ym,
                'label' => $cursor->locale(Locale::current())->translatedFormat('M'),
                'revenue' => (float) ($revenues[$ym] ?? 0),
                'expenses' => (float) ($expenses[$ym] ?? 0),
            ];
        }

        return $result;
    }
}
