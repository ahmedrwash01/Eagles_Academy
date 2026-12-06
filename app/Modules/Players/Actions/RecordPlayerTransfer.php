<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Enums\TransferType;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Models\PlayerTransfer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class RecordPlayerTransfer
{
    public function execute(
        Player $player,
        TransferType $type,
        string $title,
        string $occurredOn,
        ?int $toTeamId = null,
        ?string $details = null,
    ): PlayerTransfer {
        return DB::transaction(function () use ($player, $type, $title, $occurredOn, $toTeamId, $details): PlayerTransfer {
            $fromTeamId = $player->team_id;

            $transfer = PlayerTransfer::query()->create([
                'player_id' => $player->id,
                'type' => $type,
                'title' => $title,
                'details' => $details !== null && trim($details) !== '' ? trim($details) : null,
                'occurred_on' => $occurredOn,
                'from_team_id' => $fromTeamId,
                'to_team_id' => $toTeamId,
                'created_by' => Auth::id(),
            ]);

            if ($type === TransferType::TeamChange && $toTeamId !== null) {
                $player->forceFill(['team_id' => $toTeamId])->save();
            }

            return $transfer;
        });
    }
}
