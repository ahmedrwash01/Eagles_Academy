<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Providers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Contracts\ProfileHeaderBadge;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Support\BookingRules;

final class ActivePackageBadge implements ProfileHeaderBadge
{
    public function key(): string
    {
        return 'active_private_package';
    }

    public function page(): PageKey
    {
        return PageKey::PrivateBookings;
    }

    /**
     * @return array{label: string, variant?: string}|null
     */
    public function resolve(Player $player): ?array
    {
        $bookings = PrivateBooking::query()
            ->where('player_id', $player->id)
            ->where('status', BookingStatus::Confirmed)
            ->with(['sessions' => static fn ($q) => $q->whereNull('cancelled_at')])
            ->orderByDesc('confirmed_at')
            ->get();

        $active = $bookings->first(static fn (PrivateBooking $b): bool => BookingRules::isActivePackage($b));
        if ($active === null) {
            return null;
        }

        return [
            'label' => __('private-bookings::messages.package_line', [
                'location' => __($active->location->labelKey()),
                'count' => $active->sessions_total,
            ]),
            'variant' => 'soft-red',
        ];
    }
}
