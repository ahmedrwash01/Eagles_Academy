<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Players\Actions\ReactivatePlayer;
use App\Modules\Players\Actions\SuspendPlayer;
use App\Modules\Players\Exceptions\InvalidPlayerTransition;
use App\Modules\Players\Http\Requests\SuspendPlayerRequest;
use App\Modules\Players\Models\Player;
use Illuminate\Http\RedirectResponse;

final class PlayerSuspensionController
{
    public function suspend(SuspendPlayerRequest $request, Player $player, SuspendPlayer $action): RedirectResponse
    {
        try {
            $action->execute($player, $request->string('reason')->toString());
        } catch (InvalidPlayerTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('players::messages.suspended', ['name' => $player->name]));
    }

    public function reactivate(Player $player, ReactivatePlayer $action): RedirectResponse
    {
        try {
            $action->execute($player);
        } catch (InvalidPlayerTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('players::messages.reactivated', ['name' => $player->name]));
    }
}
