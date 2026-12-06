<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentExpired;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Support\PaymentStateMachine;

final class ExpirePendingPayments
{
    public function execute(): int
    {
        $payments = Payment::withoutBranchScope()
            ->whereIn('status', [PaymentStatus::AwaitingProof->value, PaymentStatus::Rejected->value])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($payments as $payment) {
            if (! PaymentStateMachine::canTransition($payment->status, PaymentStatus::Expired)) {
                continue;
            }
            $payment->forceFill(['status' => PaymentStatus::Expired])->save();
            PaymentExpired::dispatch($payment->id, $payment->branch_id, $payment->player_id, $payment->purpose->value);
            $count++;
        }

        return $count;
    }
}
