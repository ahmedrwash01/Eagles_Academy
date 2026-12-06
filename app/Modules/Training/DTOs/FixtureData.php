<?php

declare(strict_types=1);

namespace App\Modules\Training\DTOs;

use Carbon\CarbonImmutable;

final readonly class FixtureData
{
    public function __construct(
        public int $teamId,
        public ?string $opponent,
        public ?int $opponentTeamId,
        public ?int $competitionId,
        public CarbonImmutable $kickoffAt,
        public int $durationMinutes,
        public ?int $pitchId,
        public ?string $venueNote,
    ) {}
}
