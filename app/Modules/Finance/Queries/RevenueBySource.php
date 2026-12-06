<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Finance\DTOs\FinanceRange;
use App\Modules\Finance\Enums\RevenueSource;

final class RevenueBySource
{
    /**
     * @return list<array{source: RevenueSource, label: string, amount: float, percent: int}>
     */
    public function forRange(FinanceRange $range): array
    {
        $totals = Payment::query()
            ->selectRaw('purpose, SUM(amount) as total')
            ->where('status', PaymentStatus::Confirmed)
            ->whereBetween('paid_at', [$range->start, $range->end])
            ->groupBy('purpose')
            ->pluck('total', 'purpose')
            ->all();

        $rows = [];
        $max = 0.0;

        foreach (RevenueSource::cases() as $source) {
            $sum = 0.0;
            foreach ($source->purposes() as $purpose) {
                $sum += (float) ($totals[$purpose->value] ?? 0);
            }
            $max = max($max, $sum);
            $rows[] = ['source' => $source, 'label' => __($source->labelKey()), 'amount' => $sum];
        }

        return array_map(static fn (array $row): array => [
            'source' => $row['source'],
            'label' => $row['label'],
            'amount' => $row['amount'],
            'percent' => $max > 0 ? (int) round(($row['amount'] / $max) * 100) : 0,
        ], $rows);
    }
}
