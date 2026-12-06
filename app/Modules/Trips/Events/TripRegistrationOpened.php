<?php

declare(strict_types=1);

namespace App\Modules\Trips\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class TripRegistrationOpened
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly int $tripId,
        public readonly int $seatsTotal,
        public readonly string $price,
    ) {}
}
