<?php

declare(strict_types=1);

namespace App\Modules\Banners\Actions;

use App\Modules\Banners\Models\Banner;

final class RecordBannerView
{
    public function handle(Banner $banner): void
    {
        $banner->increment('views_count');
    }
}
