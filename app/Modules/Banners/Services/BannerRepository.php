<?php

declare(strict_types=1);

namespace App\Modules\Banners\Services;

use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Models\Banner;
use Illuminate\Support\Carbon;

final class BannerRepository
{
    /** @return list<array<string, mixed>> */
    public function activeFor(BannerAudience $audience, ?Carbon $date = null): array
    {
        $day = ($date ?? today())->toDateString();

        $audiences = $audience === BannerAudience::All
            ? [BannerAudience::All->value]
            : [BannerAudience::All->value, $audience->value];

        return Banner::query()
            ->where('is_visible', true)
            ->whereIn('audience', $audiences)
            ->whereDate('starts_on', '<=', $day)
            ->whereDate('ends_on', '>=', $day)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Banner $b): array => [
                'id' => $b->id,
                'title' => $b->title,
                'subtitle' => $b->subtitle,
                'image_url' => $b->imageUrl(),
                'target_type' => $b->target_type->value,
                'target_id' => $b->target_id,
                'target_value' => $b->target_value,
                'is_ad' => filled($b->advertiser),
            ])
            ->values()
            ->all();
    }
}
