<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class PaymentExpired
{
    use Dispatchable;

    public function __construct(
        public int $paymentId,
        public int $branchId,
        public ?int $playerId,
        public string $purpose,
    ) {}
}
