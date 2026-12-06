<?php

declare(strict_types=1);

namespace App\Modules\Content\DTOs;

use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

final readonly class NewsData
{
    public function __construct(
        public string $titleAr,
        public ?string $titleEn,
        public string $bodyAr,
        public ?string $bodyEn,
        public NewsCategory $category,
        public NewsStatus $status,
        public ?Carbon $publishedAt,
        public bool $notifyOnPublish,
        public ?UploadedFile $image = null,
        public bool $removeImage = false,
    ) {}
}
