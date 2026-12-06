<?php

declare(strict_types=1);

namespace App\Modules\Training\DTOs;

use App\Modules\Training\Enums\SessionType;
use Carbon\CarbonImmutable;

final readonly class SessionData
{
    public function __construct(
        public SessionType $type,
        public ?int $teamId,
        public int $coachId,
        public ?int $pitchId,
        public ?int $playerId,
        public CarbonImmutable $startsAt,
        public int $durationMinutes,
        public int $repeatWeeks = 0,
        public ?int $privateBookingId = null,
        public ?int $sequence = null,
    ) {}
}
