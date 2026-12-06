<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\DTOs;

use Carbon\CarbonImmutable;

final readonly class SessionSlot
{
    public function __construct(
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public ?int $pitchId = null,
        public ?string $conflictReason = null,
    ) {}
}
