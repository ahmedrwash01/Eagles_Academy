<?php

declare(strict_types=1);

namespace App\Modules\Academy\DTOs;

final readonly class TeamData
{
    /**
     * @param  list<int>  $competitionIds
     */
    public function __construct(
        public ?string $nameAr,
        public ?string $nameEn,
        public ?int $coachId,
        public ?int $defaultPitchId,
        public ?int $birthYear,
        public int $ageMin,
        public int $ageMax,
        public array $competitionIds = [],
    ) {}
}
