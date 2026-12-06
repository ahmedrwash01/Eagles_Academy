<?php

declare(strict_types=1);

namespace App\Modules\Notifications\DTOs;

final readonly class NotificationDraft
{
    /** @param array<string, string|int|float> $params */
    public function __construct(
        public AudienceSpec $audience,
        public array $params = [],
        public string $targetType = 'none',
        public ?int $targetId = null,
        public ?string $targetValue = null,
        public ?string $dedupeKey = null,
        public ?string $subjectType = null,
        public ?int $subjectId = null,
        public ?string $variant = null,
    ) {}
}
