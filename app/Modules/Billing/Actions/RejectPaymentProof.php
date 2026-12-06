<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentProofDecision;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\ProofRejectionReason;
use App\Modules\Billing\Events\PaymentProofRejected;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Billing\Services\BillingRulesProvider;
use DomainException;
use Illuminate\Support\Facades\DB;

final readonly class RejectPaymentProof
{
    public function __construct(
        private BillingRulesProvider $rulesProvider,
    ) {}

    /** @return array{payment: Payment, proof: PaymentProof, cancelled: bool} */
    public function execute(
        Payment $payment,
        User $reviewer,
        ProofRejectionReason $reason,
        ?string $note = null,
    ): array {
        if ($payment->status !== PaymentStatus::UnderReview) {
            throw new DomainException(__('billing::messages.errors.payment_not_under_review'));
        }

        $proof = $payment->latestProof()->first();
        if ($proof === null || $proof->decision !== null) {
            throw new DomainException(__('billing::messages.errors.no_pending_proof'));
        }

        $noteText = $note !== null ? trim($note) : '';
        if ($reason === ProofRejectionReason::Other && $noteText === '') {
            throw new DomainException(__('billing::messages.errors.rejection_note_required'));
        }

        $reasonLabel = $noteText !== '' ? $reason->value.': '.$noteText : $reason->value;
        $rules = $this->rulesProvider->get();
        $exhausted = $proof->attempt >= $rules->proofMaxAttempts;

        DB::transaction(function () use ($payment, $proof, $reviewer, $reasonLabel, $exhausted, $rules): void {
            $proof->forceFill([
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'decision' => PaymentProofDecision::Rejected,
                'rejection_reason' => $reasonLabel,
            ])->save();

            if ($exhausted) {
                $payment->forceFill(['status' => PaymentStatus::Cancelled])->save();
            } else {
                $payment->forceFill([
                    'status' => PaymentStatus::Rejected,
                    'expires_at' => now()->addHours($rules->proofWindowHours),
                ])->save();
            }
        });

        PaymentProofRejected::dispatch(
            $payment->id,
            $proof->id,
            $payment->branch_id,
            $payment->player_id,
            $reasonLabel,
            $exhausted,
        );

        return ['payment' => $payment->refresh(), 'proof' => $proof->refresh(), 'cancelled' => $exhausted];
    }
}
