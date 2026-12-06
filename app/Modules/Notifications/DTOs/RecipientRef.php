<?php

declare(strict_types=1);

namespace App\Modules\Notifications\DTOs;

final readonly class RecipientRef
{
    public function __construct(
        public string $type,
        public int $id,
        public string $locale = 'ar',
    ) {}
}
