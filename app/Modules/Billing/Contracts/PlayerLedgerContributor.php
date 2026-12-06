<?php

declare(strict_types=1);

namespace App\Modules\Billing\Contracts;

use App\Modules\Players\Models\Player;

interface PlayerLedgerContributor
{
    /**
     * @return list<array{sortAt: int, title: string, dateLabel: string, methodLabel: ?string, amountLabel: string, statusLabel: string, badgeVariant: string}>
     */
    public function entries(Player $player): array;
}
