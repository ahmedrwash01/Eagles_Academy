<?php

declare(strict_types=1);

namespace App\Modules\Finance\Listeners;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Events\PaymentConfirmed;
use App\Modules\Billing\Models\Payment;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Services\CashboxLedger;

final readonly class RecordCashPaymentToCashbox
{
    public function __construct(private CashboxLedger $ledger) {}

    public function handle(PaymentConfirmed $event): void
    {
        $payment = Payment::withoutBranchScope()->find($event->paymentId);
        if ($payment === null) {
            return;
        }

        if ($payment->method !== PaymentMethod::Cash || $payment->source === PaymentSource::Pos) {
            return;
        }

        $this->ledger->record(
            kind: CashboxEntryKind::CashPayment,
            amount: (string) $payment->amount,
            reference: $payment,
            note: $payment->description,
            createdByUserId: $payment->confirmed_by,
            occurredAt: $payment->paid_at ?? now(),
            branchId: $payment->branch_id,
        );
    }
}
