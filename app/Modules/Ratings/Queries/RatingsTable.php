<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Queries;

use App\Modules\Academy\Models\Team;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Models\RatingCriterion;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;

final class RatingsTable
{
    /**
     * @return array{
     *     criteria: Collection<int, RatingCriterion>,
     *     teams: Collection<int, Team>,
     *     rows: LengthAwarePaginator<int, Player>,
     *     ratingsByPlayer: array<int, Rating>,
     *     hasDrafts: bool
     * }
     */
    public function fetch(
        CarbonImmutable $period,
        ?int $teamId,
        ?int $coachId,
        string $sort,
        string $direction,
    ): array {
        $periodDate = $period->startOfMonth()->toDateString();
        $criteria = RatingCriterion::query()->active()->orderBy('sort_order')->get();
        $teams = Team::query()->orderBy('age_min')->get(['id', 'name_ar', 'name_en']);

        $query = Player::query()
            ->select('players.*')
            ->with(['team:id,coach_id,name_ar,name_en', 'team.coach:id,name'])
            ->whereNotNull('players.team_id')
            ->where('players.status', PlayerStatus::Active)
            ->leftJoin('ratings', function (JoinClause $join) use ($periodDate): void {
                $join->on('ratings.player_id', '=', 'players.id')
                    ->whereDate('ratings.period', '=', $periodDate);
            });

        if ($teamId !== null) {
            $query->where('players.team_id', $teamId);
        }

        if ($coachId !== null) {
            $query->whereHas('team', static fn ($q) => $q->where('coach_id', $coachId));
        }

        $dir = $direction === 'desc' ? 'desc' : 'asc';
        if ($sort === 'average') {
            $query->orderByRaw("COALESCE(ratings.average, -1) {$dir}")->orderBy('players.name');
        } else {
            $query->orderBy('players.name', $dir);
        }

        $paginator = $query->paginate(15)->withQueryString();
        $playerIds = $paginator->getCollection()->pluck('id')->all();

        $ratingsByPlayer = $playerIds === []
            ? []
            : Rating::query()
                ->with('scores:id,rating_id,criterion_id,score')
                ->whereIn('player_id', $playerIds)
                ->whereDate('period', $periodDate)
                ->get()
                ->keyBy('player_id')
                ->all();

        $hasDrafts = Rating::query()
            ->whereDate('period', $periodDate)
            ->whereNull('published_at')
            ->exists();

        return [
            'criteria' => $criteria,
            'teams' => $teams,
            'rows' => $paginator,
            'ratingsByPlayer' => $ratingsByPlayer,
            'hasDrafts' => $hasDrafts,
        ];
    }
}
