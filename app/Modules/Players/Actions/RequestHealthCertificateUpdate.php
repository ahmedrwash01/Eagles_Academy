<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Events\HealthCertificateUpdateRequested;
use App\Modules\Players\Models\Player;

final class RequestHealthCertificateUpdate
{
    public function execute(Player $player): Player
    {
        $player->forceFill([
            'health_certificate_update_requested_at' => now(),
        ])->save();

        event(new HealthCertificateUpdateRequested($player));

        return $player;
    }
}
