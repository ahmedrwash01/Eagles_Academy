<?php

declare(strict_types=1);

namespace App\Modules\Banners\Actions;

use App\Modules\Banners\Models\Banner;

final class SetBannerVisibility
{
    public function handle(Banner $banner, bool $visible, int $userId): Banner
    {
        $banner->update([
            'is_visible' => $visible,
            'updated_by' => $userId,
        ]);

        return $banner;
    }
}
