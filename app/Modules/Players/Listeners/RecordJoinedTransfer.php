<?php

declare(strict_types=1);

namespace App\Modules\Players\Listeners;

use App\Modules\Players\Enums\TransferType;
use App\Modules\Players\Events\PlayerActivated;
use App\Modules\Players\Models\PlayerTransfer;
use Illuminate\Support\Facades\Auth;

final class RecordJoinedTransfer
{
    public function handle(PlayerActivated $event): void
    {
        $player = $event->player;

        PlayerTransfer::query()->firstOrCreate(
            [
                'player_id' => $player->id,
                'type' => TransferType::Joined,
            ],
            [
                'title' => __('players::messages.transfers.joined_title'),
                'details' => null,
                'occurred_on' => ($player->joined_at ?? now())->toDateString(),
                'from_team_id' => null,
                'to_team_id' => $player->team_id,
                'created_by' => Auth::id(),
            ],
        );
    }
}
