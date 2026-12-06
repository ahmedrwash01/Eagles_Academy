<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Contracts;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;

interface AudienceResolver
{
    public function type(): string;

    /** @return list<RecipientRef> */
    public function resolve(AudienceSpec $spec): array;

    public function count(AudienceSpec $spec): int;

    /** @return array{key: string, params: array<string, mixed>} */
    public function label(AudienceSpec $spec): array;
}
