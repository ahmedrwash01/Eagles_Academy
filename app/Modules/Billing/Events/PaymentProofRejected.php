<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class PaymentProofRejected
{
    use Dispatchable;

    public function __construct(
        public int $paymentId,
        public int $proofId,
        public int $branchId,
        public ?int $playerId,
        public string $reason,
        public bool $cancelled,
    ) {}
}
