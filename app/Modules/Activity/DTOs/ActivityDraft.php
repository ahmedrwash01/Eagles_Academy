<?php

declare(strict_types=1);

namespace App\Modules\Activity\DTOs;

final readonly class ActivityDraft
{
    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>|null  $linkParams
     */
    public function __construct(
        public string $action,
        public ?string $subjectType = null,
        public ?int $subjectId = null,
        public array $params = [],
        public ?string $linkRoute = null,
        public ?array $linkParams = null,
    ) {}
}
