<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Finance\Models\Expense;
use App\Modules\Shared\Support\Locale;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class MonthlyBreakdown
{
    /**
     * @return list<array{month: int, label: string, revenue: float, expenses: float, net: float}>
     */
    public function forYear(int $year): array
    {
        $start = CarbonImmutable::create($year, 1, 1)->startOfDay();
        $end = $start->endOfYear();
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $revExpr = $isSqlite ? "strftime('%m', paid_at)" : "DATE_FORMAT(paid_at, '%m')";
        $expExpr = $isSqlite ? "strftime('%m', spent_on)" : "DATE_FORMAT(spent_on, '%m')";

        $revs = Payment::query()
            ->selectRaw("{$revExpr} as m, SUM(amount) as total")
            ->where('status', PaymentStatus::Confirmed)
            ->whereBetween('paid_at', [$start, $end])
            ->groupByRaw($revExpr)
            ->pluck('total', 'm')
            ->all();

        $exps = Expense::query()
            ->selectRaw("{$expExpr} as m, SUM(amount) as total")
            ->whereDate('spent_on', '>=', $start->toDateString())
            ->whereDate('spent_on', '<=', $end->toDateString())
            ->groupByRaw($expExpr)
            ->pluck('total', 'm')
            ->all();

        $rows = [];
        for ($m = 1; $m <= 12; $m++) {
            $key = sprintf('%02d', $m);
            $rev = (float) ($revs[$key] ?? 0);
            $exp = (float) ($exps[$key] ?? 0);
            $rows[] = [
                'month' => $m,
                'label' => CarbonImmutable::create($year, $m, 1)->locale(Locale::current())->translatedFormat('F'),
                'revenue' => $rev,
                'expenses' => $exp,
                'net' => $rev - $exp,
            ];
        }

        return $rows;
    }
}
