<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Players\Actions\RecordPlayerTransfer;
use App\Modules\Players\Enums\TransferType;
use App\Modules\Players\Http\Requests\StoreTransferRequest;
use App\Modules\Players\Models\Player;
use Illuminate\Http\RedirectResponse;

final class PlayerTransferController
{
    public function store(StoreTransferRequest $request, Player $player, RecordPlayerTransfer $action): RedirectResponse
    {
        $toTeam = $request->validated('to_team_id');

        $action->execute(
            player: $player,
            type: TransferType::from((string) $request->validated('type')),
            title: (string) $request->validated('title'),
            occurredOn: (string) $request->validated('occurred_on'),
            details: $request->validated('details'),
            toTeamId: is_numeric($toTeam) ? (int) $toTeam : null,
        );

        return back()->with('success', __('players::messages.transfers.recorded'));
    }
}
