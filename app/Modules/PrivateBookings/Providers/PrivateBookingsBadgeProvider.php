<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Providers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\Shared\Contracts\NavBadgeProvider;

final class PrivateBookingsBadgeProvider implements NavBadgeProvider
{
    public function counts(User $user): array
    {
        return [
            PageKey::PrivateBookings->value => PrivateBooking::query()
                ->where('status', BookingStatus::Pending)
                ->count(),
        ];
    }
}
