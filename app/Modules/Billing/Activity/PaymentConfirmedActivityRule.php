<?php

declare(strict_types=1);

namespace App\Modules\Billing\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Events\PaymentConfirmed;
use App\Modules\Billing\Models\Payment;

final class PaymentConfirmedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return PaymentConfirmed::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof PaymentConfirmed) {
            return null;
        }

        $payment = Payment::query()->with('player')->find($event->paymentId);
        if ($payment === null || $payment->source !== PaymentSource::Manual) {
            return null;
        }

        return new ActivityDraft(
            action: 'billing.payment_confirmed',
            subjectType: 'payment',
            subjectId: $payment->id,
            params: [
                'amount' => $payment->amount,
                'player' => $payment->player->name ?? '-',
            ],
            linkRoute: 'subscriptions.index',
        );
    }
}
