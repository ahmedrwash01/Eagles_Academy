<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Players\Actions\ManagePlayerLogin;
use App\Modules\Players\Http\Requests\UpdatePlayerAppLoginRequest;
use App\Modules\Players\Models\Player;
use Illuminate\Http\RedirectResponse;

final class PlayerAppLoginController
{
    public function update(
        UpdatePlayerAppLoginRequest $request,
        Player $player,
        ManagePlayerLogin $action,
    ): RedirectResponse {
        if ($request->string('action')->toString() === 'disable') {
            $action->disable($player);

            return back()->with('success', __('players::profile.app_login.disabled_success'));
        }

        $plain = $action->enable($player, (string) $request->validated('player_phone'));

        return back()
            ->with('success', __('players::profile.app_login.enabled_success'))
            ->with('player_temporary_password', $plain)
            ->with('player_login_phone', $player->fresh()?->player_phone);
    }

    public function reset(Player $player, ManagePlayerLogin $action): RedirectResponse
    {
        if (! $player->can_login || $player->player_phone === null) {
            return back()->with('error', __('players::profile.app_login.not_enabled'));
        }

        $plain = $action->resetPassword($player);

        return back()
            ->with('success', __('players::profile.app_login.password_reset_success'))
            ->with('player_temporary_password', $plain)
            ->with('player_login_phone', $player->player_phone);
    }
}
