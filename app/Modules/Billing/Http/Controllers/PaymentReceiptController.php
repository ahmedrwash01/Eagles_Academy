<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use Illuminate\Contracts\View\View;

final class PaymentReceiptController
{
    public function __invoke(Payment $payment): View
    {
        abort_unless($payment->status === PaymentStatus::Confirmed, 404);
        $payment->load(['player.guardian', 'plan', 'paymentAccount', 'confirmer']);

        return view('billing::receipt', [
            'payment' => $payment,
        ]);
    }
}
