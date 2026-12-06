<?php

declare(strict_types=1);

namespace App\Modules\Banners\Support;

use App\Modules\Banners\Enums\BannerState;
use App\Modules\Banners\Models\Banner;
use Illuminate\Support\Carbon;

final class BannerStateResolver
{
    public static function resolve(Banner $banner, ?Carbon $today = null): BannerState
    {
        if (! $banner->is_visible) {
            return BannerState::Stopped;
        }

        $day = ($today ?? today())->copy()->startOfDay();

        if ($banner->starts_on->copy()->startOfDay()->isAfter($day)) {
            return BannerState::Scheduled;
        }

        if ($banner->ends_on->copy()->startOfDay()->isBefore($day)) {
            return BannerState::Ended;
        }

        return BannerState::ShownNow;
    }
}
