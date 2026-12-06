<?php

declare(strict_types=1);

namespace App\Modules\Pos\DTOs;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Models\PosInvoice;

final readonly class SaleContext
{
    public function __construct(
        public PosInvoice $invoice,
        public PaymentMethod $method,
        public int $cashierId,
        public ?Player $player = null,
    ) {}
}
