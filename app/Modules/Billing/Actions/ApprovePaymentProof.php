<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentProofDecision;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentProofApproved;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use DomainException;
use Illuminate\Support\Facades\DB;

final readonly class ApprovePaymentProof
{
    public function __construct(
        private ConfirmPayment $confirmPayment,
    ) {}

    /** @return array{payment: Payment, proof: PaymentProof, activated: bool, activationError: ?string} */
    public function execute(
        Payment $payment,
        User $reviewer,
        bool $verifiedInAccount,
        bool $activatePlayer = false,
        bool $confirmAmountMismatch = false,
        ?string $statementReference = null,
        ?string $duplicateOverrideReason = null,
    ): array {
        if ($payment->status !== PaymentStatus::UnderReview) {
            throw new DomainException(__('billing::messages.errors.payment_not_under_review'));
        }
        if (! $verifiedInAccount) {
            throw new DomainException(__('billing::messages.errors.verification_required'));
        }

        $proof = $payment->latestProof()->first();
        if ($proof === null || $proof->decision !== null) {
            throw new DomainException(__('billing::messages.errors.no_pending_proof'));
        }

        $mismatch = bccomp((string) $proof->amount_claimed, (string) $payment->amount, 2) !== 0;
        if ($mismatch && ! $confirmAmountMismatch) {
            throw new DomainException(__('billing::messages.errors.amount_mismatch_confirmation_required'));
        }

        $confirmedDup = PaymentProof::query()
            ->where('file_hash', $proof->file_hash)
            ->where('payment_id', '!=', $payment->id)
            ->whereHas('payment', static fn ($q) => $q->where('status', PaymentStatus::Confirmed->value))
            ->exists();

        if ($confirmedDup) {
            if (! $reviewer->is_owner) {
                throw new DomainException(__('billing::messages.errors.duplicate_proof_owner_only'));
            }
            if ($duplicateOverrideReason === null || trim($duplicateOverrideReason) === '') {
                throw new DomainException(__('billing::messages.errors.duplicate_override_reason_required'));
            }
        }

        $confirmed = DB::transaction(function () use (
            $payment, $proof, $reviewer, $activatePlayer, $statementReference, $duplicateOverrideReason,
        ): array {
            $result = $this->confirmPayment->execute($payment, $reviewer->id, $activatePlayer);

            $proof->forceFill([
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'decision' => PaymentProofDecision::Approved,
                'verified_in_account' => true,
                'statement_reference' => $statementReference !== null && trim($statementReference) !== '' ? trim($statementReference) : null,
                'duplicate_override_reason' => $duplicateOverrideReason !== null && trim($duplicateOverrideReason) !== '' ? trim($duplicateOverrideReason) : null,
            ])->save();

            return $result;
        });

        PaymentProofApproved::dispatch(
            $payment->id,
            $proof->id,
            $payment->branch_id,
            $payment->player_id,
            $payment->purpose->value,
            $confirmed['activated'],
        );

        return [
            'payment' => $confirmed['payment'],
            'proof' => $proof->refresh(),
            'activated' => $confirmed['activated'],
            'activationError' => $confirmed['activationError'],
        ];
    }
}
