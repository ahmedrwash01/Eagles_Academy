<?php

declare(strict_types=1);

namespace App\Modules\Pos\DTOs;

use App\Modules\Pos\Enums\SaleKind;

final readonly class CartLine
{
    public function __construct(
        public SaleKind $kind,
        public int $itemId,
        public ?int $size = null,
        public int $quantity = 1,
    ) {}
}
