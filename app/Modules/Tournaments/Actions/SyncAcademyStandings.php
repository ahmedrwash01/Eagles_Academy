<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Actions;

use App\Modules\Academy\Models\Competition;
use App\Modules\Training\Models\Fixture;
use Illuminate\Support\Facades\DB;

final class SyncAcademyStandings
{
    public function handle(Competition $competition): void
    {
        $academyRows = $competition->standings()->whereNotNull('team_id')->get();
        if ($academyRows->isEmpty()) {
            return;
        }

        $fixtures = Fixture::withoutBranchScope()
            ->where('competition_id', $competition->id)
            ->whereNull('cancelled_at')
            ->whereNotNull('result_recorded_at')
            ->get();

        DB::transaction(function () use ($academyRows, $fixtures): void {
            foreach ($academyRows as $row) {
                $teamFixtures = $fixtures->where('team_id', $row->team_id);
                $won = 0;
                $drawn = 0;
                $lost = 0;
                $gf = 0;
                $ga = 0;

                foreach ($teamFixtures as $fixture) {
                    $our = (int) $fixture->our_score;
                    $opp = (int) $fixture->opponent_score;
                    $gf += $our;
                    $ga += $opp;
                    if ($our > $opp) {
                        $won++;
                    } elseif ($our === $opp) {
                        $drawn++;
                    } else {
                        $lost++;
                    }
                }

                $row->update([
                    'played' => $won + $drawn + $lost,
                    'won' => $won,
                    'drawn' => $drawn,
                    'lost' => $lost,
                    'goals_for' => $gf,
                    'goals_against' => $ga,
                    'points' => (3 * $won) + $drawn,
                ]);
            }
        });
    }
}
