<?php

declare(strict_types=1);

namespace App\Modules\Pos\Queries;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Pos\Enums\InvoiceStatus;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Pos\Models\PosShift;

final class ShiftTotals
{
    /**
     * @return array{
     *     openingBalance: string,
     *     cashSales: string,
     *     cashCount: int,
     *     electronicSales: string,
     *     returnsTotal: string,
     *     expectedCash: string,
     *     invoiceCount: int
     * }
     */
    public function forShift(PosShift $shift): array
    {
        $paidOrReturned = PosInvoice::query()
            ->where('shift_id', $shift->id)
            ->whereIn('status', [InvoiceStatus::Paid, InvoiceStatus::Returned])
            ->get(['status', 'payment_method', 'total']);

        $cashInvoices = $paidOrReturned->where('payment_method', PaymentMethod::Cash);
        $electronicInvoices = $paidOrReturned->filter(static fn (PosInvoice $i): bool => $i->payment_method !== null && $i->payment_method !== PaymentMethod::Cash);

        $returnsQuery = PosInvoice::query()
            ->where('return_shift_id', $shift->id)
            ->where('status', InvoiceStatus::Returned);

        $returnsTotalCents = (int) round(((float) $returnsQuery->sum('total')) * 100);
        $cashReturnsCents = (int) round(((float) (clone $returnsQuery)->where('payment_method', PaymentMethod::Cash)->sum('total')) * 100);

        $openingCents = (int) round(((float) $shift->opening_balance) * 100);
        $cashCents = (int) round(((float) $cashInvoices->sum('total')) * 100);
        $electronicCents = (int) round(((float) $electronicInvoices->sum('total')) * 100);
        $expectedCents = $openingCents + $cashCents - $cashReturnsCents;

        return [
            'openingBalance' => number_format($openingCents / 100, 2, '.', ''),
            'cashSales' => number_format($cashCents / 100, 2, '.', ''),
            'cashCount' => $cashInvoices->count(),
            'electronicSales' => number_format($electronicCents / 100, 2, '.', ''),
            'returnsTotal' => number_format($returnsTotalCents / 100, 2, '.', ''),
            'expectedCash' => number_format($expectedCents / 100, 2, '.', ''),
            'invoiceCount' => $paidOrReturned->count(),
        ];
    }
}
