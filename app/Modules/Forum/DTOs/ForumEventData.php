<?php

declare(strict_types=1);

namespace App\Modules\Forum\DTOs;

use App\Modules\Forum\Enums\EventStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

final readonly class ForumEventData
{
    public function __construct(
        public string $titleAr,
        public ?string $titleEn,
        public string $descriptionAr,
        public ?string $descriptionEn,
        public string $locationAr,
        public ?string $locationEn,
        public Carbon $startsAt,
        public ?Carbon $endsAt,
        public EventStatus $status,
        public bool $notifyOnPublish,
        public ?UploadedFile $coverImage = null,
        public bool $removeCover = false,
    ) {}
}
