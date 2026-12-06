<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Queries;

use App\Modules\Coaches\Enums\CoachStatus;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Coaches\Services\CoachMetricRegistry;
use Illuminate\Support\Collection;

final class CoachCards
{
    public function __construct(
        private readonly CoachActivity $activity,
        private readonly CoachMetricRegistry $metrics,
    ) {}

    /**
     * @return Collection<int, array{
     *     coach: Coach,
     *     status: CoachStatus,
     *     hasPrivate: bool,
     *     metrics: list<array{key: string, labelKey: string, value: int|string, url: ?string}>,
     *     subtitle: string
     * }>
     */
    public function fetch(): Collection
    {
        $coaches = Coach::query()
            ->with([
                'teams:id,coach_id,name_ar,name_en,birth_year',
                'user:id,username,is_active',
            ])
            ->orderBy('id')
            ->get();

        if ($coaches->isEmpty()) {
            return collect();
        }

        $statuses = $this->activity->statusesFor($coaches);
        $hasPrivate = $this->activity->hasPrivateFor($coaches);
        $resolvedMetrics = $this->metrics->resolveFor($coaches);

        return $coaches->map(function (Coach $coach) use ($statuses, $hasPrivate, $resolvedMetrics): array {
            $teamsList = $coach->teams->pluck('name')->implode(' · ');

            return [
                'coach' => $coach,
                'status' => $statuses[$coach->id] ?? CoachStatus::OffDuty,
                'hasPrivate' => $hasPrivate[$coach->id] ?? false,
                'metrics' => $resolvedMetrics[$coach->id] ?? [],
                'subtitle' => $teamsList !== '' ? "{$coach->title} · {$teamsList}" : $coach->title,
            ];
        });
    }
}
