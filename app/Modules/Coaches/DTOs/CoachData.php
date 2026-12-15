<?php

declare(strict_types=1);

namespace App\Modules\Coaches\DTOs;

final readonly class CoachData
{
    public function __construct(
        public string $name,
        public string $phone,
        public string $titleAr,
        public string $titleEn,
        public bool $isOnLeave = false,
        public bool $trainsGoalkeepers = false,
        public bool $createAccount = false,
        public ?string $username = null,
        public ?string $password = null,
    ) {}
}
