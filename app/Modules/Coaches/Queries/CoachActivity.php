<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Queries;

use App\Modules\Coaches\Enums\CoachStatus;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Training\DTOs\ScheduleEntry;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Queries\ScheduleEntries;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class CoachActivity
{
    public function __construct(private readonly ScheduleEntries $entries) {}

    /**
     * @param  Collection<int, Coach>  $coaches
     * @return array<int, CoachStatus>
     */
    public function statusesFor(Collection $coaches, ?CarbonInterface $now = null): array
    {
        if ($coaches->isEmpty()) {
            return [];
        }

        $ref = $now !== null ? CarbonImmutable::instance($now) : CarbonImmutable::now();

        $activeIds = $this->entries
            ->between($ref, $ref->addSecond())
            ->filter(static fn (ScheduleEntry $e): bool => $e->startsAt->lte($ref) && $e->endsAt->gt($ref) && $e->coachId !== null)
            ->map(static fn (ScheduleEntry $e): int => (int) $e->coachId)
            ->unique()
            ->all();

        $statuses = [];
        foreach ($coaches as $coach) {
            if ($coach->is_on_leave) {
                $statuses[$coach->id] = CoachStatus::OnLeave;
            } elseif (in_array($coach->id, $activeIds, true)) {
                $statuses[$coach->id] = CoachStatus::OnPitch;
            } else {
                $statuses[$coach->id] = CoachStatus::OffDuty;
            }
        }

        return $statuses;
    }

    /**
     * @param  Collection<int, Coach>  $coaches
     * @return array<int, bool>
     */
    public function hasPrivateFor(Collection $coaches, ?CarbonInterface $now = null): array
    {
        if ($coaches->isEmpty()) {
            return [];
        }

        $ref = $now !== null ? CarbonImmutable::instance($now) : CarbonImmutable::now();
        $coachIds = $coaches->pluck('id')->all();

        $privateIds = TrainingSession::query()
            ->notCancelled()
            ->whereIn('coach_id', $coachIds)
            ->where('type', SessionType::Private)
            ->where('ends_at', '>=', $ref->subDays(30))
            ->distinct()
            ->pluck('coach_id')
            ->all();

        $result = [];
        foreach ($coachIds as $id) {
            $result[$id] = in_array($id, $privateIds, true);
        }

        return $result;
    }
}
