<?php

declare(strict_types=1);

namespace App\Modules\Notifications\DTOs;

final readonly class AudienceSpec
{
    /** @param array<string, mixed> $ref */
    public function __construct(
        public string $type,
        public array $ref = [],
        public ?int $branchId = null,
    ) {}
}
