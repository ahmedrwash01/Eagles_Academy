<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Support;

use App\Modules\Tournaments\Models\CompetitionStanding;
use Illuminate\Support\Collection;

final class StandingsRanking
{
    /**
     * @param  Collection<int, CompetitionStanding>  $rows
     * @return Collection<int, CompetitionStanding>
     */
    public static function sort(Collection $rows): Collection
    {
        return $rows->sort(static function (CompetitionStanding $a, CompetitionStanding $b): int {
            $pts = $b->points <=> $a->points;
            if ($pts !== 0) {
                return $pts;
            }

            $gdA = $a->goals_for - $a->goals_against;
            $gdB = $b->goals_for - $b->goals_against;
            $gd = $gdB <=> $gdA;
            if ($gd !== 0) {
                return $gd;
            }

            $gf = $b->goals_for <=> $a->goals_for;
            if ($gf !== 0) {
                return $gf;
            }

            return strcmp($a->team_name, $b->team_name);
        })->values();
    }
}
