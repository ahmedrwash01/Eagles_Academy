<?php

declare(strict_types=1);

namespace App\Modules\Training\DTOs;

use App\Modules\Training\Enums\ScheduleEntryKind;
use Carbon\CarbonImmutable;

final readonly class ScheduleEntry
{
    public function __construct(
        public ScheduleEntryKind $kind,
        public string $source,
        public int $id,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public string $title,
        public ?string $coachName,
        public ?string $pitchName,
        public ?int $pitchId,
        public ?int $coachId,
        public ?int $teamId,
        public ?int $playerId,
        public bool $isCancelled,
        public string $editUrl,
    ) {}

    public function subtitle(): string
    {
        $parts = array_filter([$this->coachName, $this->pitchName], static fn (?string $v): bool => $v !== null && $v !== '');

        return implode(' · ', $parts);
    }

    public function durationMinutes(): int
    {
        return max(0, (int) $this->startsAt->diffInMinutes($this->endsAt));
    }
}
