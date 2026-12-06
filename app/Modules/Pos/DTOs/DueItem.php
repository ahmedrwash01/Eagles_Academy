<?php

declare(strict_types=1);

namespace App\Modules\Pos\DTOs;

final readonly class DueItem
{
    public function __construct(
        public string $title,
        public string $subtitle,
        public string $amount,
        public string $badge,
        public string $badgeVariant,
        public string $action,
        public ?CartLine $cartLine = null,
        public ?int $kitDeliveryId = null,
        public bool $deliveryOnly = false,
    ) {}
}
