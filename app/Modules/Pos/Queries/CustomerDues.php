<?php

declare(strict_types=1);

namespace App\Modules\Pos\Queries;

use App\Modules\Players\Models\Player;
use App\Modules\Pos\DTOs\DueItem;
use App\Modules\Pos\Services\DueRegistry;

final readonly class CustomerDues
{
    public function __construct(private DueRegistry $registry) {}

    /**
     * @return list<DueItem>
     */
    public function forPlayer(Player $player): array
    {
        return $this->registry->forPlayer($player);
    }
}
