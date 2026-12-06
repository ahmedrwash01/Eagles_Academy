<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class RatingReminderRequested
{
    use Dispatchable;

    public function __construct(
        public readonly int $coachId,
        public readonly string $period,
    ) {}
}
