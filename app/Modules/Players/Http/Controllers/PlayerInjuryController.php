<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Players\Actions\SetPlayerInjury;
use App\Modules\Players\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class PlayerInjuryController
{
    public function __invoke(Request $request, Player $player, SetPlayerInjury $action): RedirectResponse
    {
        $validated = $request->validate([
            'injured_until' => ['nullable', 'date'],
        ]);

        $date = $validated['injured_until'] ?? null;
        $action->execute($player, is_string($date) ? $date : null);

        $messageKey = $date !== null && $date !== ''
            ? 'players::profile.injury_marked'
            : 'players::profile.injury_cleared';

        return back()->with('toast_success', __($messageKey));
    }
}
