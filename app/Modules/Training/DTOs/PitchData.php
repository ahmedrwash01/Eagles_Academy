<?php

declare(strict_types=1);

namespace App\Modules\Training\DTOs;

use App\Modules\Training\Enums\PitchFormat;
use App\Modules\Training\Enums\PitchSurface;

final readonly class PitchData
{
    public function __construct(
        public string $nameAr,
        public string $nameEn,
        public PitchSurface $surface,
        public PitchFormat $size,
        public bool $isOwned,
        public ?string $hourlyRent,
        public bool $hasLighting,
    ) {}
}
