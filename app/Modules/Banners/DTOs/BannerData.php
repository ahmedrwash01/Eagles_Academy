<?php

declare(strict_types=1);

namespace App\Modules\Banners\DTOs;

use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

final readonly class BannerData
{
    public function __construct(
        public string $titleAr,
        public ?string $titleEn,
        public string $subtitleAr,
        public ?string $subtitleEn,
        public BannerTarget $targetType,
        public ?int $targetId,
        public ?string $targetValue,
        public BannerAudience $audience,
        public Carbon $startsOn,
        public Carbon $endsOn,
        public ?string $advertiser,
        public ?string $adValue,
        public bool $isVisible,
        public ?UploadedFile $image = null,
    ) {}
}
