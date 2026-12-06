<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Queries;

use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Fixture;
use Illuminate\Support\Collection;

final class EligiblePlayers
{
    /**
     * @return array{
     *     eligible: Collection<int, Player>,
     *     unavailable: Collection<int, array{player: Player, reason: string}>
     * }
     */
    public function forFixture(Fixture $fixture): array
    {
        $players = Player::query()
            ->where('team_id', $fixture->team_id)
            ->whereIn('status', [
                PlayerStatus::Active,
                PlayerStatus::Suspended,
                PlayerStatus::Frozen,
            ])
            ->orderBy('jersey_number')
            ->orderBy('name')
            ->get(['id', 'name', 'jersey_number', 'position', 'status', 'injured_until']);

        $eligible = collect();
        $unavailable = collect();

        foreach ($players as $player) {
            if ($player->status === PlayerStatus::Suspended) {
                $unavailable->push(['player' => $player, 'reason' => 'suspended']);
            } elseif ($player->status === PlayerStatus::Frozen) {
                $unavailable->push(['player' => $player, 'reason' => 'frozen']);
            } elseif ($player->isInjured()) {
                $unavailable->push(['player' => $player, 'reason' => 'injured']);
            } else {
                $eligible->push($player);
            }
        }

        return [
            'eligible' => $eligible->values(),
            'unavailable' => $unavailable->values(),
        ];
    }
}
