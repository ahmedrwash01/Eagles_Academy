<?php

declare(strict_types=1);

namespace App\Modules\Pos\DTOs;

final readonly class Cart
{
    /**
     * @param  list<CartLine>  $lines
     */
    public function __construct(
        public array $lines,
    ) {}
}
