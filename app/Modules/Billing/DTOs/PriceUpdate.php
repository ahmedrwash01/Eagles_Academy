<?php

declare(strict_types=1);

namespace App\Modules\Billing\DTOs;

final readonly class PriceUpdate
{
    public function __construct(
        public string $subjectType,
        public int $subjectId,
        public string $price,
        public bool $isActive,
    ) {}
}
