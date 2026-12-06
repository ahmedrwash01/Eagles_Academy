<?php

declare(strict_types=1);

namespace App\Modules\Pos\Services;

use Illuminate\Support\Facades\DB;

final class InvoiceNumbers
{
    public function preview(int $branchId): string
    {
        $period = now()->format('ym');
        $last = (int) (DB::table('pos_invoice_counters')
            ->where('branch_id', $branchId)
            ->where('period', $period)
            ->value('last_number') ?? 0);

        return $this->format($period, $last + 1);
    }

    public function next(int $branchId): string
    {
        $period = now()->format('ym');

        return DB::transaction(function () use ($branchId, $period): string {
            $row = DB::table('pos_invoice_counters')
                ->where('branch_id', $branchId)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                $next = 1;
                DB::table('pos_invoice_counters')->insert([
                    'branch_id' => $branchId,
                    'period' => $period,
                    'last_number' => $next,
                ]);
            } else {
                $next = ((int) $row->last_number) + 1;
                DB::table('pos_invoice_counters')
                    ->where('branch_id', $branchId)
                    ->where('period', $period)
                    ->update(['last_number' => $next]);
            }

            return $this->format($period, $next);
        });
    }

    private function format(string $period, int $seq): string
    {
        return sprintf('INV-%s-%04d', $period, $seq);
    }
}
