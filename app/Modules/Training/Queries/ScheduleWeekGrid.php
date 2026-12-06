<?php

declare(strict_types=1);

namespace App\Modules\Training\Queries;

use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\DTOs\ScheduleEntry;
use App\Modules\Training\Models\Pitch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class ScheduleWeekGrid
{
    public function __construct(
        private readonly ScheduleEntries $entries,
        private readonly PitchOccupancy $occupancy,
    ) {}

    /**
     * @param  list<int>|null  $teamIds
     * @return array{
     *     week: AcademyWeek,
     *     days: list<array{date: CarbonImmutable, dateString: string, isToday: bool, entries: Collection<int, ScheduleEntry>}>,
     *     pitches: Collection<int, Pitch>,
     *     occupancy: array<int, array{bookedMinutes: int, capacityMinutes: int, percent: int}>,
     *     prevWeek: string,
     *     nextWeek: string
     * }
     */
    public function fetch(?string $weekDate, ?int $pitchId, ?int $coachId = null, ?array $teamIds = null): array
    {
        $parsedDate = null;
        if ($weekDate !== null && $weekDate !== '') {
            try {
                $parsedDate = CarbonImmutable::parse($weekDate);
            } catch (\Throwable) {
                $parsedDate = null;
            }
        }

        $week = AcademyWeek::forDate($parsedDate);
        $pitches = Pitch::query()->orderBy('id')->get();
        $entries = $this->entries->between($week->start, $week->end, $pitchId);
        if ($coachId !== null) {
            $allowedTeams = $teamIds ?? [];
            $entries = $entries->filter(static fn (ScheduleEntry $e): bool => $e->coachId === $coachId || ($e->teamId !== null && in_array($e->teamId, $allowedTeams, true)))->values();
        }
        $today = CarbonImmutable::today();

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $week->start->addDays($i);
            $dateString = $day->toDateString();

            $days[] = [
                'date' => $day,
                'dateString' => $dateString,
                'isToday' => $day->isSameDay($today),
                'entries' => $entries
                    ->filter(static fn (ScheduleEntry $e): bool => $e->startsAt->toDateString() === $dateString)
                    ->values(),
            ];
        }

        return [
            'week' => $week,
            'days' => $days,
            'pitches' => $pitches,
            'occupancy' => $this->occupancy->forPitches($pitches, $week),
            'prevWeek' => $week->start->subWeek()->toDateString(),
            'nextWeek' => $week->start->addWeek()->toDateString(),
        ];
    }
}
