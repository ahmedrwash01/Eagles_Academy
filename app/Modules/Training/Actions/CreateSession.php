<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Training\DTOs\SessionData;
use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Events\ScheduleEntryScheduled;
use App\Modules\Training\Exceptions\ScheduleConflictException;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Services\ConflictDetector;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CreateSession
{
    public function __construct(
        private readonly ConflictDetector $conflicts,
        private readonly CurrentBranch $currentBranch,
    ) {}

    /**
     * @return Collection<int, TrainingSession>
     */
    public function execute(SessionData $data): Collection
    {
        $occurrences = [];
        $messages = [];

        for ($week = 0; $week <= $data->repeatWeeks; $week++) {
            $start = $data->startsAt->addWeeks($week);
            $end = $start->addMinutes($data->durationMinutes);
            $occurrences[] = [$start, $end];

            foreach ($this->conflicts->detect($start, $end, $data->pitchId, $data->coachId, $data->playerId) as $conflict) {
                $messages[] = $conflict['message'];
            }
        }

        if ($messages !== []) {
            throw new ScheduleConflictException(array_values(array_unique($messages)));
        }

        return DB::transaction(function () use ($data, $occurrences): Collection {
            $created = collect();

            foreach ($occurrences as [$start, $end]) {
                $session = TrainingSession::query()->create([
                    'branch_id' => $this->currentBranch->id(),
                    'type' => $data->type,
                    'team_id' => $data->teamId,
                    'coach_id' => $data->coachId,
                    'pitch_id' => $data->pitchId,
                    'player_id' => $data->playerId,
                    'private_booking_id' => $data->privateBookingId,
                    'sequence' => $data->sequence,
                    'starts_at' => $start,
                    'ends_at' => $end,
                ]);

                ScheduleEntryScheduled::dispatch(ScheduleEntryKind::fromSessionType($data->type), $session->id);
                $created->push($session);
            }

            return $created;
        });
    }
}
