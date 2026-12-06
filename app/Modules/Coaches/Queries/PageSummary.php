<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Queries;

use App\Modules\Academy\Models\Team;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\Queries\ScheduleEntries;

final class PageSummary
{
    public function __construct(private readonly ScheduleEntries $entries) {}

    /**
     * @return array{coaches: int, teams: int, sessionsThisWeek: int}
     */
    public function fetch(): array
    {
        [$start, $end] = AcademyWeek::bounds();

        return [
            'coaches' => Coach::query()->count(),
            'teams' => Team::query()->count(),
            'sessionsThisWeek' => $this->entries->between($start, $end)->count(),
        ];
    }
}
