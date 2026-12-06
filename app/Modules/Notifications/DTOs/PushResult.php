<?php

declare(strict_types=1);

namespace App\Modules\Notifications\DTOs;

final readonly class PushResult
{
    /**
     * @param  list<string>  $succeededTokens
     * @param  array<string, string>  $failedTokens
     * @param  list<string>  $invalidTokens
     */
    public function __construct(
        public array $succeededTokens = [],
        public array $failedTokens = [],
        public array $invalidTokens = [],
    ) {}
}
