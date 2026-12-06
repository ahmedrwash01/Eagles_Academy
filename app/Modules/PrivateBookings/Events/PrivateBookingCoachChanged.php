<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class PrivateBookingCoachChanged
{
    use Dispatchable;

    public function __construct(
        public readonly int $bookingId,
        public readonly ?int $previousCoachId,
        public readonly int $newCoachId,
    ) {}
}
