<?php

declare(strict_types=1);

namespace App\Modules\Banners\Actions;

use App\Modules\Banners\Models\Banner;

final class RecordBannerClick
{
    public function handle(Banner $banner): void
    {
        $banner->increment('clicks_count');
    }
}
