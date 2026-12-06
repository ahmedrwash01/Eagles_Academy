<?php

declare(strict_types=1);

namespace App\Modules\Notifications\DTOs;

final readonly class PushMessage
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public string $title,
        public string $body,
        public string $type,
        public array $data = [],
    ) {}
}
