<?php

declare(strict_types=1);

namespace App\Modules\Banners\Actions;

use App\Modules\Banners\Models\Banner;
use App\Modules\Shared\Services\ImageStorage;

final class DeleteBanner
{
    public function __construct(
        private readonly ImageStorage $images,
    ) {}

    public function handle(Banner $banner): void
    {
        $this->images->delete($banner->image_path);
        $banner->delete();
    }
}
