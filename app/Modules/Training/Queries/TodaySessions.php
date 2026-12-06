<?php

declare(strict_types=1);

namespace App\Modules\Training\Queries;

use App\Modules\Training\DTOs\ScheduleEntry;
use App\Modules\Training\Enums\SessionTimeStatus;
use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class TodaySessions
{
    public function __construct(private readonly ScheduleEntries $entries) {}

    /**
     * @return Collection<int, array{entry: ScheduleEntry, status: SessionTimeStatus}>
     */
    public function forToday(?CarbonInterface $now = null): Collection
    {
        $reference = CarbonImmutable::instance($now ?? now());

        $entries = $this->entries
            ->between($reference->startOfDay(), $reference->endOfDay())
            ->filter(static fn (ScheduleEntry $entry): bool => $entry->startsAt->isSameDay($reference))
            ->values();

        return self::mapWithStatus($entries, $reference);
    }

    /**
     * @template TItem of ScheduleEntry|TrainingSession
     *
     * @param  Collection<int, TItem>  $items
     * @return Collection<int, array{entry: TItem, status: SessionTimeStatus}>
     */
    public static function mapWithStatus(Collection $items, CarbonInterface $now): Collection
    {
        $nextAssigned = false;

        return $items->map(function (ScheduleEntry|TrainingSession $item) use ($now, &$nextAssigned): array {
            $status = self::computeStatus($item, $now, $nextAssigned);
            if ($status === SessionTimeStatus::Next) {
                $nextAssigned = true;
            }

            return [
                'entry' => $item,
                'status' => $status,
            ];
        });
    }

    public static function computeStatus(
        ScheduleEntry|TrainingSession $item,
        CarbonInterface $now,
        bool $nextAlreadyAssigned,
    ): SessionTimeStatus {
        $startsAt = $item instanceof ScheduleEntry ? $item->startsAt : $item->starts_at;
        $endsAt = $item instanceof ScheduleEntry ? $item->endsAt : $item->ends_at;

        if ($endsAt->lte($now)) {
            return SessionTimeStatus::Finished;
        }

        if ($startsAt->lte($now) && $endsAt->gt($now)) {
            return SessionTimeStatus::Ongoing;
        }

        if (! $nextAlreadyAssigned) {
            return SessionTimeStatus::Next;
        }

        return SessionTimeStatus::Upcoming;
    }
}
