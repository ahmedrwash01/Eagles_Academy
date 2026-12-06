<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Metrics;

use App\Modules\Coaches\Contracts\CoachCardMetric;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;

final class PendingRatingsMetric implements CoachCardMetric
{
    public function key(): string
    {
        return 'pending_ratings';
    }

    public function labelKey(): string
    {
        return 'ratings::messages.metrics.pending_ratings';
    }

    public function order(): int
    {
        return 30;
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

        $periodDate = now()->startOfMonth()->toDateString();

        $counts = Player::query()
            ->join('teams', 'teams.id', '=', 'players.team_id')
            ->leftJoin('ratings', function (JoinClause $join) use ($periodDate): void {
                $join->on('ratings.player_id', '=', 'players.id')
                    ->whereDate('ratings.period', '=', $periodDate);
            })
            ->whereIn('teams.coach_id', $coachIds)
            ->whereNull('teams.deleted_at')
            ->where('players.status', PlayerStatus::Active)
            ->whereNull('ratings.id')
            ->groupBy('teams.coach_id')
            ->selectRaw('teams.coach_id, COUNT(*) as aggregate')
            ->pluck('aggregate', 'teams.coach_id');

        $result = [];
        foreach ($coachIds as $id) {
            $result[$id] = (int) ($counts[$id] ?? 0);
        }

        return $result;
    }
}
