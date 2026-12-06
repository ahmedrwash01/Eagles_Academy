<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Academy\Models\Team;
use App\Modules\Training\DTOs\FixtureData;
use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Events\ScheduleEntryRescheduled;
use App\Modules\Training\Exceptions\ScheduleConflictException;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Services\ConflictDetector;

final class UpdateFixture
{
    public function __construct(private readonly ConflictDetector $conflicts) {}

    public function execute(Fixture $fixture, FixtureData $data): Fixture
    {
        $coachId = Team::query()->whereKey($data->teamId)->value('coach_id');
        $end = $data->kickoffAt->addMinutes($data->durationMinutes);

        $found = $this->conflicts->detect(
            $data->kickoffAt,
            $end,
            $data->pitchId,
            $coachId !== null ? (int) $coachId : null,
            ignoreFixtureId: $fixture->id,
        );

        if ($found !== []) {
            throw new ScheduleConflictException(array_column($found, 'message'));
        }

        $rescheduled = ! $fixture->kickoff_at->equalTo($data->kickoffAt)
            || $fixture->duration_minutes !== $data->durationMinutes
            || $fixture->pitch_id !== $data->pitchId
            || $fixture->team_id !== $data->teamId;

        $fixture->update([
            'team_id' => $data->teamId,
            'opponent' => $data->opponent,
            'opponent_team_id' => $data->opponentTeamId,
            'competition_id' => $data->competitionId,
            'kickoff_at' => $data->kickoffAt,
            'duration_minutes' => $data->durationMinutes,
            'pitch_id' => $data->pitchId,
            'venue_note' => $data->venueNote,
        ]);

        if ($rescheduled) {
            ScheduleEntryRescheduled::dispatch(ScheduleEntryKind::Match, $fixture->id);
        }

        return $fixture->refresh();
    }
}
