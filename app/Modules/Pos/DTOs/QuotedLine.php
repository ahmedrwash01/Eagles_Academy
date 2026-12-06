<?php

declare(strict_types=1);

namespace App\Modules\Pos\DTOs;

use App\Modules\Pos\Enums\SaleKind;

final readonly class QuotedLine
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        public SaleKind $kind,
        public int $itemId,
        public ?int $size,
        public int $quantity,
        public string $unitPrice,
        public string $grossTotal,
        public string $titleAr,
        public string $titleEn,
        public ?string $periodText = null,
        public string $discountShare = '0.00',
        public string $netTotal = '0.00',
        public bool $eligibleForSiblingDiscount = false,
        public array $errors = [],
    ) {}

    public function withDiscount(string $discountShare, string $netTotal): self
    {
        return new self(
            kind: $this->kind,
            itemId: $this->itemId,
            size: $this->size,
            quantity: $this->quantity,
            unitPrice: $this->unitPrice,
            grossTotal: $this->grossTotal,
            titleAr: $this->titleAr,
            titleEn: $this->titleEn,
            periodText: $this->periodText,
            discountShare: $discountShare,
            netTotal: $netTotal,
            eligibleForSiblingDiscount: $this->eligibleForSiblingDiscount,
            errors: $this->errors,
        );
    }
}
