<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Players\Actions\MarkKitDelivered;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class KitDeliveryController
{
    public function update(Request $request, Player $player, KitDelivery $kitDelivery, MarkKitDelivered $action): RedirectResponse
    {
        abort_unless($kitDelivery->player_id === $player->id, 404);

        $delivered = $request->boolean('delivered');
        $action->execute($kitDelivery, $delivered);

        return back()->with('success', __($delivered ? 'players::messages.kit.marked' : 'players::messages.kit.unmarked'));
    }
}
