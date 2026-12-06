<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\SuspensionSource;
use App\Modules\Players\Events\PlayerSuspended;
use App\Modules\Players\Exceptions\InvalidPlayerTransition;
use App\Modules\Players\Models\Player;

final class SuspendPlayer
{
    public function execute(
        Player $player,
        ?string $reason = null,
        SuspensionSource $source = SuspensionSource::Manual,
    ): Player {
        if (! in_array($player->status, [PlayerStatus::Active, PlayerStatus::Frozen], true)) {
            throw new InvalidPlayerTransition(__('players::messages.errors.cannot_suspend'));
        }

        $trimmed = $reason !== null ? trim($reason) : null;

        $player->forceFill([
            'status' => PlayerStatus::Suspended,
            'suspension_reason' => $trimmed !== '' ? $trimmed : null,
            'suspension_source' => $source,
        ])->save();

        event(new PlayerSuspended($player));

        return $player;
    }
}
