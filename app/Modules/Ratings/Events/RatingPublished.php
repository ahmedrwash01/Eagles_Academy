<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class RatingPublished
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly int $ratingId,
        public readonly int $playerId,
    ) {}
}
