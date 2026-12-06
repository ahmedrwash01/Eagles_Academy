<?php

declare(strict_types=1);

namespace App\Modules\Banners\Actions;

use App\Modules\Banners\DTOs\BannerData;
use App\Modules\Banners\Models\Banner;
use App\Modules\Shared\Services\ImageStorage;

final class SaveBanner
{
    public function __construct(
        private readonly ImageStorage $images,
    ) {}

    public function handle(?Banner $banner, BannerData $data, int $userId, ?int $branchId = null): Banner
    {
        $imagePath = $banner !== null ? $banner->image_path : '';
        if ($data->image !== null) {
            $imagePath = $this->images->store($data->image, 'banners', $imagePath !== '' ? $imagePath : null);
        }

        $sortOrder = $banner !== null
            ? $banner->sort_order
            : ((int) Banner::query()->max('sort_order')) + 1;

        $record = $banner ?? new Banner(['created_by' => $userId, 'branch_id' => $branchId, 'sort_order' => $sortOrder]);
        $record->fill([
            'image_path' => $imagePath,
            'title_ar' => $data->titleAr,
            'title_en' => $data->titleEn,
            'subtitle_ar' => $data->subtitleAr,
            'subtitle_en' => $data->subtitleEn,
            'target_type' => $data->targetType,
            'target_id' => $data->targetId,
            'target_value' => $data->targetValue,
            'audience' => $data->audience,
            'starts_on' => $data->startsOn,
            'ends_on' => $data->endsOn,
            'advertiser' => $data->advertiser,
            'ad_value' => $data->adValue,
            'is_visible' => $data->isVisible,
            'updated_by' => $userId,
        ]);
        $record->save();

        return $record;
    }
}
