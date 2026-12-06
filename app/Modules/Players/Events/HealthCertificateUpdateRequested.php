<?php

declare(strict_types=1);

namespace App\Modules\Players\Events;

use App\Modules\Players\Models\Player;

final readonly class HealthCertificateUpdateRequested
{
    public function __construct(
        public Player $player,
    ) {}
}
