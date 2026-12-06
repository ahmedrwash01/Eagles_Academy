<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Metrics;

use App\Modules\Coaches\Contracts\LinkableCoachCardMetric;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Collection;

final class PlayersMetric implements LinkableCoachCardMetric
{
    public function key(): string
    {
        return 'players';
    }

    public function labelKey(): string
    {
        return 'coaches::messages.metrics.players';
    }

    public function order(): int
    {
        return 10;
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

        $counts = Player::query()
            ->join('teams', 'teams.id', '=', 'players.team_id')
            ->whereIn('teams.coach_id', $coachIds)
            ->whereNull('teams.deleted_at')
            ->whereIn('players.status', [
                PlayerStatus::Active,
                PlayerStatus::Suspended,
                PlayerStatus::Frozen,
            ])
            ->groupBy('teams.coach_id')
            ->selectRaw('teams.coach_id, COUNT(*) as aggregate')
            ->pluck('aggregate', 'teams.coach_id');

        $result = [];
        foreach ($coachIds as $id) {
            $result[$id] = (int) ($counts[$id] ?? 0);
        }

        return $result;
    }

    public function url(Coach $coach): string
    {
        return route('players.index', ['coach' => $coach->id]);
    }
}
