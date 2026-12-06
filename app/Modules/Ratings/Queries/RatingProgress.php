<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Queries;

use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Support\RatingPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class RatingProgress
{
    /**
     * @return array{
     *     ratedCount: int,
     *     expectedCount: int,
     *     dueCount: int,
     *     deadline: CarbonImmutable,
     *     coaches: Collection<int, array{coach: Coach, rated: int, expected: int<1, max>, percent: int, complete: bool}>
     * }
     */
    public function forPeriod(CarbonImmutable $period): array
    {
        $periodDate = $period->startOfMonth()->toDateString();

        $expectedByCoach = Player::query()
            ->join('teams', 'teams.id', '=', 'players.team_id')
            ->whereNull('teams.deleted_at')
            ->whereNotNull('teams.coach_id')
            ->where('players.status', PlayerStatus::Active)
            ->groupBy('teams.coach_id')
            ->selectRaw('teams.coach_id, COUNT(*) as aggregate')
            ->pluck('aggregate', 'teams.coach_id');

        $ratedByCoach = Rating::query()
            ->join('players', 'players.id', '=', 'ratings.player_id')
            ->join('teams', 'teams.id', '=', 'players.team_id')
            ->whereNull('teams.deleted_at')
            ->where('players.status', PlayerStatus::Active)
            ->whereDate('ratings.period', $periodDate)
            ->whereNotNull('teams.coach_id')
            ->groupBy('teams.coach_id')
            ->selectRaw('teams.coach_id, COUNT(DISTINCT ratings.player_id) as aggregate')
            ->pluck('aggregate', 'teams.coach_id');

        $coaches = Coach::query()->orderBy('name')->get(['id', 'name']);

        $totalExpected = 0;
        $totalRated = 0;

        $coachRows = $coaches->map(function (Coach $coach) use ($expectedByCoach, $ratedByCoach, &$totalExpected, &$totalRated): array {
            $expected = (int) ($expectedByCoach[$coach->id] ?? 0);
            $rated = min($expected, (int) ($ratedByCoach[$coach->id] ?? 0));
            $totalExpected += $expected;
            $totalRated += $rated;

            return [
                'coach' => $coach,
                'rated' => $rated,
                'expected' => $expected,
                'percent' => $expected > 0 ? (int) round(($rated / $expected) * 100) : 100,
                'complete' => $rated >= $expected,
            ];
        })->filter(static fn (array $row): bool => $row['expected'] > 0)->values();

        return [
            'ratedCount' => $totalRated,
            'expectedCount' => $totalExpected,
            'dueCount' => max(0, $totalExpected - $totalRated),
            'deadline' => RatingPeriod::deadline($period),
            'coaches' => $coachRows,
        ];
    }
}
