<?php

declare(strict_types=1);

namespace App\Modules\Billing\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Billing\Events\PaymentProofApproved;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;

final class PaymentProofApprovedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return PaymentProofApproved::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof PaymentProofApproved) {
            return null;
        }

        $payment = Payment::query()->with('player')->find($event->paymentId);
        $proof = PaymentProof::query()->find($event->proofId);
        if ($payment === null) {
            return null;
        }

        return new ActivityDraft(
            action: 'billing.proof_approved',
            subjectType: 'payment',
            subjectId: $payment->id,
            params: [
                'payment_id' => $payment->id,
                'reference' => $proof !== null ? ($proof->statement_reference ?? $proof->reference_number ?? '-') : '-',
                'player' => $payment->player->name ?? '-',
            ],
            linkRoute: 'subscriptions.index',
        );
    }
}
