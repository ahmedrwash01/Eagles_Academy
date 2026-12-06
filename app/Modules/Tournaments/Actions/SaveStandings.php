<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Actions;

use App\Modules\Academy\Models\Competition;
use Illuminate\Support\Facades\DB;

final class SaveStandings
{
    /** @param list<array{team_name: string, team_id: int|null, played: int, won: int, drawn: int, lost: int, goals_for: int, goals_against: int}> $rows */
    public function handle(Competition $competition, array $rows): void
    {
        DB::transaction(function () use ($competition, $rows): void {
            $competition->standings()->delete();

            foreach ($rows as $row) {
                $competition->standings()->create([
                    'team_name' => $row['team_name'],
                    'team_id' => $row['team_id'],
                    'played' => $row['played'],
                    'won' => $row['won'],
                    'drawn' => $row['drawn'],
                    'lost' => $row['lost'],
                    'goals_for' => $row['goals_for'],
                    'goals_against' => $row['goals_against'],
                    'points' => (3 * $row['won']) + $row['drawn'],
                ]);
            }
        });
    }
}
