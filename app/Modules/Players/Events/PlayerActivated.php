<?php

declare(strict_types=1);

namespace App\Modules\Players\Events;

use App\Modules\Players\Models\Player;

final readonly class PlayerActivated
{
    public function __construct(
        public Player $player,
    ) {}
}
