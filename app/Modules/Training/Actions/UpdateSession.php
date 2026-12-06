<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Training\DTOs\SessionData;
use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Events\ScheduleEntryRescheduled;
use App\Modules\Training\Exceptions\ScheduleConflictException;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Services\ConflictDetector;

final class UpdateSession
{
    public function __construct(private readonly ConflictDetector $conflicts) {}

    public function execute(TrainingSession $session, SessionData $data): TrainingSession
    {
        $end = $data->startsAt->addMinutes($data->durationMinutes);

        $found = $this->conflicts->detect(
            $data->startsAt,
            $end,
            $data->pitchId,
            $data->coachId,
            $data->playerId,
            ignoreSessionId: $session->id,
        );

        if ($found !== []) {
            throw new ScheduleConflictException(array_column($found, 'message'));
        }

        $rescheduled = ! $session->starts_at->equalTo($data->startsAt)
            || ! $session->ends_at->equalTo($end)
            || $session->pitch_id !== $data->pitchId
            || $session->coach_id !== $data->coachId;

        $session->update([
            'type' => $data->type,
            'team_id' => $data->teamId,
            'coach_id' => $data->coachId,
            'pitch_id' => $data->pitchId,
            'player_id' => $data->playerId,
            'starts_at' => $data->startsAt,
            'ends_at' => $end,
        ]);

        if ($rescheduled) {
            ScheduleEntryRescheduled::dispatch(ScheduleEntryKind::fromSessionType($data->type), $session->id);
        }

        return $session->refresh();
    }
}
