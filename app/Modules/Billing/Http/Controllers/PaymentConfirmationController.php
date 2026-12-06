<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Exceptions\PaymentNotConfirmable;
use App\Modules\Billing\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class PaymentConfirmationController
{
    public function __invoke(
        Request $request,
        Payment $payment,
        ConfirmPayment $confirm,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        try {
            $result = $confirm->execute($payment, $user->id, $request->boolean('activate'));
        } catch (PaymentNotConfirmable $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        if ($result['activationError'] !== null) {
            return back()->with('status', __('billing::messages.flash.confirmed_awaiting_activation', [
                'reason' => $result['activationError'],
            ]));
        }

        return back()->with('status', __('billing::messages.flash.payment_confirmed'));
    }
}
