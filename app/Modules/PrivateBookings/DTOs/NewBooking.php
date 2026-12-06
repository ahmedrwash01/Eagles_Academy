<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\DTOs;

use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingSource;

final readonly class NewBooking
{
    /**
     * @param  list<int>  $preferredDays
     */
    public function __construct(
        public int $playerId,
        public int $packageId,
        public BookingFocus $focus,
        public BookingSource $source,
        public ?int $preferredCoachId = null,
        public array $preferredDays = [],
        public ?string $preferredAfterTime = null,
        public ?string $preferredNotes = null,
        public ?int $paymentId = null,
    ) {}
}
