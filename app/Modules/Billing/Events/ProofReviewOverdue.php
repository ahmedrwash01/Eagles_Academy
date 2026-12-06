<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class ProofReviewOverdue
{
    use Dispatchable;

    public function __construct(
        public int $paymentId,
        public int $proofId,
        public int $branchId,
        public int $hoursWaiting,
    ) {}
}
