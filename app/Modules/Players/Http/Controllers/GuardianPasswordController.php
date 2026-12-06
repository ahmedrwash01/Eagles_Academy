<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Players\Actions\ResetGuardianPassword;
use App\Modules\Players\Models\Player;
use Illuminate\Http\RedirectResponse;

final class GuardianPasswordController
{
    public function __invoke(Player $player, ResetGuardianPassword $action): RedirectResponse
    {
        $password = $action->execute($player->guardian);

        return back()
            ->with('success', __('players::messages.password_reset_success'))
            ->with('temporary_password', $password)
            ->with('guardian_phone', $player->guardian->phone);
    }
}
