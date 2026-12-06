<?php

declare(strict_types=1);

namespace App\Modules\Players\Profile\Contracts;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Players\Models\Player;

interface ProfileHeaderBadge
{
    public function key(): string;

    public function page(): PageKey;

    /**
     * @return array{label: string, variant?: string}|null
     */
    public function resolve(Player $player): ?array;
}
