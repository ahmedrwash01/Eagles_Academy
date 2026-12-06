<?php

declare(strict_types=1);

namespace App\Modules\Billing\Queries;

use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class ConfirmedPaymentTotals
{
    public function sum(PaymentPurpose $purpose, ?CarbonInterface $month = null): float
    {
        $ref = CarbonImmutable::instance($month ?? now());

        return (float) Payment::query()
            ->where('purpose', $purpose)
            ->where('status', PaymentStatus::Confirmed)
            ->whereBetween('paid_at', [$ref->startOfMonth(), $ref->endOfMonth()])
            ->sum('amount');
    }
}
