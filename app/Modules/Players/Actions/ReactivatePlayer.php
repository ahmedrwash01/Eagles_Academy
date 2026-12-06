<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Events\PlayerReactivated;
use App\Modules\Players\Exceptions\InvalidPlayerTransition;
use App\Modules\Players\Models\Player;

final class ReactivatePlayer
{
    public function execute(Player $player): Player
    {
        if ($player->status !== PlayerStatus::Suspended) {
            throw new InvalidPlayerTransition(__('players::messages.errors.cannot_reactivate'));
        }

        $player->forceFill([
            'status' => PlayerStatus::Active,
            'suspension_reason' => null,
            'suspension_source' => null,
        ])->save();

        event(new PlayerReactivated($player));

        return $player;
    }
}
