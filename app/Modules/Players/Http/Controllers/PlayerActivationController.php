<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Players\Actions\ActivatePlayer;
use App\Modules\Players\Actions\RejectPlayer;
use App\Modules\Players\Exceptions\PlayerCannotBeActivated;
use App\Modules\Players\Http\Requests\RejectPlayerRequest;
use App\Modules\Players\Models\Player;
use Illuminate\Http\RedirectResponse;

final class PlayerActivationController
{
    public function activate(Player $player, ActivatePlayer $action): RedirectResponse
    {
        try {
            $action->execute($player);
        } catch (PlayerCannotBeActivated $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('players::messages.activated', ['name' => $player->name]));
    }

    public function reject(RejectPlayerRequest $request, Player $player, RejectPlayer $action): RedirectResponse
    {
        try {
            $action->execute($player, $request->string('reason')->toString());
        } catch (PlayerCannotBeActivated $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('players::messages.rejected', ['name' => $player->name]));
    }
}
