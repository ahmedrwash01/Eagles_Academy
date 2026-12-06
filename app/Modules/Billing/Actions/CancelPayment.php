<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Support\PaymentStateMachine;

final class CancelPayment
{
    public function execute(Payment $payment): Payment
    {
        PaymentStateMachine::assertTransition($payment->status, PaymentStatus::Cancelled);

        $payment->forceFill(['status' => PaymentStatus::Cancelled])->save();

        return $payment->refresh();
    }
}
