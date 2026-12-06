<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Metrics;

use App\Modules\Coaches\Contracts\CoachCardMetric;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\Queries\ScheduleEntries;
use Illuminate\Support\Collection;

final class SessionsPerWeekMetric implements CoachCardMetric
{
    public function __construct(private readonly ScheduleEntries $entries) {}

    public function key(): string
    {
        return 'sessions_per_week';
    }

    public function labelKey(): string
    {
        return 'coaches::messages.metrics.sessions_per_week';
    }

    public function order(): int
    {
        return 20;
    }

    /**
     * @param  Collection<int, Coach>  $coaches
     * @return array<int, int>
     */
    public function resolve(Collection $coaches): array
    {
        $coachIds = $coaches->pluck('id')->all();
        if ($coachIds === []) {
            return [];
        }

        [$start, $end] = AcademyWeek::bounds();
        $counts = [];

        foreach ($this->entries->between($start, $end) as $entry) {
            if ($entry->coachId !== null) {
                $counts[$entry->coachId] = ($counts[$entry->coachId] ?? 0) + 1;
            }
        }

        $result = [];
        foreach ($coachIds as $id) {
            $result[$id] = $counts[$id] ?? 0;
        }

        return $result;
    }
}
