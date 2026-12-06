<?php

declare(strict_types=1);

namespace App\Modules\Pos\DTOs;

use App\Modules\Pos\Enums\DiscountType;

final readonly class DiscountChoice
{
    public function __construct(
        public DiscountType $type,
        public string $manualAmount = '0.00',
        public ?string $reason = null,
    ) {}
}
