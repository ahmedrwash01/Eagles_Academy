<?php

declare(strict_types=1);

namespace App\Modules\Pos\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class PosInvoicePaid
{
    use Dispatchable;

    public function __construct(
        public readonly int $invoiceId,
        public readonly int $branchId,
        public readonly int $shiftId,
        public readonly string $total,
    ) {}
}
