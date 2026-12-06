<?php

declare(strict_types=1);

namespace App\Modules\Pos\Contracts;

use App\Modules\Players\Models\Player;
use App\Modules\Pos\DTOs\DueItem;

interface PlayerDueProvider
{
    /**
     * @return list<DueItem>
     */
    public function dues(Player $player): array;
}
