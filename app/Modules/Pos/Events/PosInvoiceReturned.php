<?php

declare(strict_types=1);

namespace App\Modules\Pos\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class PosInvoiceReturned
{
    use Dispatchable;

    public function __construct(
        public readonly int $invoiceId,
        public readonly int $branchId,
        public readonly int $returnShiftId,
        public readonly string $total,
    ) {}
}
