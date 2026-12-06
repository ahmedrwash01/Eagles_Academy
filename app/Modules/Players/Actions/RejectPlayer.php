<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Events\PlayerRejected;
use App\Modules\Players\Exceptions\PlayerCannotBeActivated;
use App\Modules\Players\Models\Player;

final class RejectPlayer
{
    public function execute(Player $player, ?string $reason = null): Player
    {
        if ($player->status !== PlayerStatus::Pending) {
            throw new PlayerCannotBeActivated(__('players::messages.errors.not_pending'));
        }

        $trimmed = $reason !== null ? trim($reason) : null;

        $player->forceFill([
            'status' => PlayerStatus::Rejected,
            'rejected_at' => now(),
            'rejection_reason' => $trimmed !== '' ? $trimmed : null,
        ])->save();

        event(new PlayerRejected($player));

        return $player;
    }
}
