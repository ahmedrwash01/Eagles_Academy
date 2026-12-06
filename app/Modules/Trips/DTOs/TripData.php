<?php

declare(strict_types=1);

namespace App\Modules\Trips\DTOs;

use App\Modules\Trips\Enums\TripStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

final readonly class TripData
{
    public function __construct(
        public string $titleAr,
        public ?string $titleEn,
        public string $descriptionAr,
        public ?string $descriptionEn,
        public string $programAr,
        public ?string $programEn,
        public string $includesAr,
        public ?string $includesEn,
        public string $destination,
        public ?string $meetingPoint,
        public Carbon $startsOn,
        public ?Carbon $endsOn,
        public string $price,
        public int $seatsTotal,
        public ?Carbon $registrationOpensAt,
        public ?Carbon $paymentDueOn,
        public TripStatus $status,
        public bool $notifyOnPublish,
        public ?UploadedFile $coverImage = null,
        public bool $removeCover = false,
    ) {}
}
