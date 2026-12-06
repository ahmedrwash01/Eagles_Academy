<?php

declare(strict_types=1);

namespace App\Modules\Players\Contracts;

use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Models\Player;

interface KitStockGateway
{
    public function issue(Player $player, KitItem $item, ?int $userId = null): void;

    public function restock(Player $player, KitItem $item, ?int $userId = null): void;
}
