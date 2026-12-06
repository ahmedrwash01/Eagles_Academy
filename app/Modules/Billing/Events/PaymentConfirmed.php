<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class PaymentConfirmed
{
    use Dispatchable;

    public function __construct(
        public readonly int $paymentId,
        public readonly int $branchId,
        public readonly ?int $playerId,
        public readonly string $purpose,
        public readonly bool $playerActivated,
    ) {}
}
