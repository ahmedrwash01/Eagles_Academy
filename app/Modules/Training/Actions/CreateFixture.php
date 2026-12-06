<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Training\DTOs\FixtureData;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Events\ScheduleEntryScheduled;
use App\Modules\Training\Exceptions\ScheduleConflictException;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Services\ConflictDetector;

final class CreateFixture
{
    public function __construct(
        private readonly ConflictDetector $conflicts,
        private readonly CurrentBranch $currentBranch,
    ) {}

    public function execute(FixtureData $data): Fixture
    {
        $coachId = Team::query()->whereKey($data->teamId)->value('coach_id');
        $end = $data->kickoffAt->addMinutes($data->durationMinutes);

        $found = $this->conflicts->detect(
            $data->kickoffAt,
            $end,
            $data->pitchId,
            $coachId !== null ? (int) $coachId : null,
        );

        if ($found !== []) {
            throw new ScheduleConflictException(array_column($found, 'message'));
        }

        $fixture = Fixture::query()->create([
            'branch_id' => $this->currentBranch->id(),
            'team_id' => $data->teamId,
            'opponent' => $data->opponent,
            'opponent_team_id' => $data->opponentTeamId,
            'competition_id' => $data->competitionId,
            'kickoff_at' => $data->kickoffAt,
            'duration_minutes' => $data->durationMinutes,
            'pitch_id' => $data->pitchId,
            'venue_note' => $data->venueNote,
            'lineup_status' => LineupStatus::None,
        ]);

        ScheduleEntryScheduled::dispatch(ScheduleEntryKind::Match, $fixture->id);

        return $fixture;
    }
}
