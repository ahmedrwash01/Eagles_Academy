<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case AwaitingProof = 'awaiting_proof';
    case UnderReview = 'under_review';
    case Rejected = 'rejected';
    case Confirmed = 'confirmed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
}
