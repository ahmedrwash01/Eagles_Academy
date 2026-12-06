<?php

declare(strict_types=1);

namespace App\Modules\Players\Providers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Players\Queries\PlayerSummary;
use App\Modules\Shared\Contracts\NavBadgeProvider;

final readonly class PlayersBadgeProvider implements NavBadgeProvider
{
    public function __construct(
        private PlayerSummary $playerSummary,
    ) {}

    public function counts(User $user): array
    {
        return [
            PageKey::Players->value => $this->playerSummary->pendingCount(),
        ];
    }
}
