<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Fixture;

final class DemoLineupSeeder
{
    public function seed(Branch $branch, Team $team, Fixture $mainFixture): void
    {
        $teamPlayers = Player::withoutBranchScope()
            ->where('team_id', $team->id)
            ->where('status', PlayerStatus::Active)
            ->orderBy('id')
            ->get();

        while ($teamPlayers->count() < 14) {
            $teamPlayers->push(Player::factory()->create([
                'branch_id' => $branch->id,
                'team_id' => $team->id,
                'status' => PlayerStatus::Active,
            ]));
        }

        foreach ($teamPlayers->take(11)->values() as $slot => $player) {
            FixtureLineupPlayer::query()->create([
                'fixture_id' => $mainFixture->id,
                'player_id' => $player->id,
                'slot_index' => $slot,
            ]);
        }

        foreach ($teamPlayers->slice(11)->values() as $order => $player) {
            FixtureLineupPlayer::query()->create([
                'fixture_id' => $mainFixture->id,
                'player_id' => $player->id,
                'bench_order' => $order,
            ]);
        }

        $assignedIds = FixtureLineupPlayer::query()->pluck('player_id')->all();

        Player::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->where('status', PlayerStatus::Active)
            ->whereNotIn('id', $assignedIds)
            ->take(2)
            ->update(['injured_until' => now()->addDays(10)->toDateString()]);
    }
}
