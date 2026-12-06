<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings;

use App\Modules\Players\Profile\Contracts\ProfileHeaderBadge;
use App\Modules\PrivateBookings\Activity\PrivateBookingConfirmedActivityRule;
use App\Modules\PrivateBookings\Notifications\BookingCancelledRule;
use App\Modules\PrivateBookings\Notifications\BookingCoachChangedRule;
use App\Modules\PrivateBookings\Notifications\BookingConfirmedRule;
use App\Modules\PrivateBookings\Pos\PrivatePackageSaleHandler;
use App\Modules\PrivateBookings\Providers\ActivePackageBadge;
use App\Modules\PrivateBookings\Providers\PrivateBookingsBadgeProvider;
use App\Modules\Shared\Contracts\NavBadgeProvider;
use Illuminate\Support\ServiceProvider;

final class PrivateBookingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(PrivateBookingsBadgeProvider::class, NavBadgeProvider::class);
        $this->app->tag(ActivePackageBadge::class, ProfileHeaderBadge::class);
        $this->app->tag([PrivatePackageSaleHandler::class], 'pos.sale_handlers');
        $this->app->tag([
            BookingConfirmedRule::class,
            BookingCoachChangedRule::class,
            BookingCancelledRule::class,
        ], 'notifications.rules');
        $this->app->tag(PrivateBookingConfirmedActivityRule::class, 'activity.rules');
    }
}
