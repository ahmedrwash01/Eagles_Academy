<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class PrivateBookingRequested
{
    use Dispatchable;

    public function __construct(public readonly int $bookingId) {}
}
