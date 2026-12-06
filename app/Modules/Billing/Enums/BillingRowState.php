<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum BillingRowState: string
{
    case AwaitingProof = 'awaiting_proof';
    case UnderReview = 'under_review';
    case ProofRejected = 'proof_rejected';
    case AwaitingConfirmation = 'awaiting_confirmation';
    case AwaitingActivation = 'awaiting_activation';
    case Paid = 'paid';
    case Late = 'late';
    case SuspendedLate = 'suspended_late';
    case Frozen = 'frozen';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function labelKey(): string
    {
        return "billing::messages.row_states.{$this->value}";
    }
}
