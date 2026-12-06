<?php

declare(strict_types=1);

namespace App\Modules\Trips\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class TripCancelled
{
    use Dispatchable;
    use SerializesModels;

    /** @param list<int> $playerIds */
    public function __construct(
        public readonly int $tripId,
        public readonly array $playerIds,
    ) {}
}
