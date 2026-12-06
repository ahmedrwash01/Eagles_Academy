<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Exceptions\InvalidPlayerTransition;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Facades\Auth;

final class ReviewHealthCertificate
{
    public function execute(Player $player): Player
    {
        if ($player->health_certificate_path === null || $player->health_certificate_path === '') {
            throw new InvalidPlayerTransition(__('players::messages.errors.missing_certificate'));
        }

        $player->forceFill([
            'health_certificate_reviewed_at' => now(),
            'health_certificate_reviewed_by' => Auth::id(),
        ])->save();

        return $player;
    }
}
