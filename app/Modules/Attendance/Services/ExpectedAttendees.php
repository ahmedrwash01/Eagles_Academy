<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\DTOs\AttendanceEntryRef;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Collection;

final class ExpectedAttendees
{
    /**
     * @return Collection<int, Player>
     */
    public function forRef(AttendanceEntryRef $ref): Collection
    {
        if ($ref->type === 'session') {
            $session = TrainingSession::query()->findOrFail($ref->id);

            return $this->forSession($session);
        }

        $fixture = Fixture::query()->findOrFail($ref->id);

        return $this->forFixture($fixture);
    }

    /**
     * @return Collection<int, Player>
     */
    public function forSession(TrainingSession $session): Collection
    {
        if ($session->type === SessionType::Private) {
            return $session->player_id !== null
                ? Player::query()->whereKey($session->player_id)->get(['id', 'name', 'jersey_number', 'position'])
                : collect();
        }

        if ($session->team_id === null) {
            return collect();
        }

        return Player::query()
            ->where('team_id', $session->team_id)
            ->where('status', PlayerStatus::Active)
            ->orderBy('jersey_number')
            ->orderBy('name')
            ->get(['id', 'name', 'jersey_number', 'position']);
    }

    /**
     * @return Collection<int, Player>
     */
    public function forFixture(Fixture $fixture): Collection
    {
        $lineupIds = FixtureLineupPlayer::query()
            ->where('fixture_id', $fixture->id)
            ->pluck('player_id')
            ->all();

        if ($lineupIds !== []) {
            return Player::query()
                ->whereIn('id', $lineupIds)
                ->orderBy('jersey_number')
                ->orderBy('name')
                ->get(['id', 'name', 'jersey_number', 'position']);
        }

        $teamIds = array_filter([$fixture->team_id, $fixture->opponent_team_id]);

        return Player::query()
            ->whereIn('team_id', $teamIds)
            ->where('status', PlayerStatus::Active)
            ->orderBy('jersey_number')
            ->orderBy('name')
            ->get(['id', 'name', 'jersey_number', 'position']);
    }
}
