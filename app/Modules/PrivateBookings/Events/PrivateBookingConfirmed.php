<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class PrivateBookingConfirmed
{
    use Dispatchable;

    /**
     * @param  list<int>  $sessionIds
     */
    public function __construct(
        public readonly int $bookingId,
        public readonly int $coachId,
        public readonly array $sessionIds,
    ) {}
}
