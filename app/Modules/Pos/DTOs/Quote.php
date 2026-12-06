<?php

declare(strict_types=1);

namespace App\Modules\Pos\DTOs;

use App\Modules\Pos\Enums\DiscountType;

final readonly class Quote
{
    /**
     * @param  list<QuotedLine>  $lines
     * @param  list<string>  $errors
     */
    public function __construct(
        public array $lines,
        public string $subtotal,
        public DiscountType $discountType,
        public string $discountAmount,
        public string $total,
        public ?string $changeGiven,
        public bool $siblingEligible,
        public int $siblingPercent,
        public array $errors = [],
    ) {}

    public function isValid(): bool
    {
        return $this->errors === [] && $this->lines !== [];
    }
}
