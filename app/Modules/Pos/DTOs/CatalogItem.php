<?php

declare(strict_types=1);

namespace App\Modules\Pos\DTOs;

use App\Modules\Pos\Enums\CatalogCategory;
use App\Modules\Pos\Enums\SaleKind;

final readonly class CatalogItem
{
    /**
     * @param  list<array{size: int, quantity: int}>  $sizes
     */
    public function __construct(
        public SaleKind $kind,
        public CatalogCategory $category,
        public int $itemId,
        public string $name,
        public ?string $subtitle,
        public string $price,
        public ?string $tag = null,
        public bool $tagDanger = false,
        public bool $hasSizes = false,
        public array $sizes = [],
        public bool $allowsWalkIn = false,
    ) {}
}
