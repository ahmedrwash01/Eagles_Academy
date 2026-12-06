<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Models\Player;
use Carbon\CarbonImmutable;

final class SetPlayerInjury
{
    public function execute(Player $player, ?string $injuredUntil): Player
    {
        $date = ($injuredUntil !== null && trim($injuredUntil) !== '')
            ? CarbonImmutable::parse($injuredUntil)->toDateString()
            : null;

        $player->update(['injured_until' => $date]);

        return $player->refresh();
    }
}
