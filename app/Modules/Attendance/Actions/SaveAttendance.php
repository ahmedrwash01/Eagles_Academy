<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Attendance\DTOs\AttendanceEntryRef;
use App\Modules\Attendance\DTOs\AttendanceInput;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Events\PlayerMarkedAbsent;
use App\Modules\Attendance\Exceptions\AttendanceNotRecordable;
use App\Modules\Attendance\Exceptions\StaleAttendanceSheet;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Attendance\Services\ExpectedAttendees;
use App\Modules\Shared\Enums\RecordedVia;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Facades\DB;

final class SaveAttendance
{
    public function __construct(
        private readonly ExpectedAttendees $expectedAttendees,
        private readonly CurrentBranch $currentBranch,
    ) {}

    public function execute(AttendanceInput $input, bool $allowEarlyWindow = false): AttendanceSheet
    {
        $branchId = $this->resolveRecordableBranch($input->entry, $allowEarlyWindow);
        $events = [];

        $sheet = DB::transaction(function () use ($input, $branchId, &$events): AttendanceSheet {
            $existing = AttendanceSheet::query()
                ->with(['editor:id,name', 'recorder:id,name'])
                ->where('attendable_type', $input->entry->type)
                ->where('attendable_id', $input->entry->id)
                ->lockForUpdate()
                ->first();

            return $existing !== null
                ? $this->updateExistingSheet($existing, $input, $events)
                : $this->createNewSheet($input, $branchId, $events);
        });

        foreach ($events as $event) {
            PlayerMarkedAbsent::dispatch($event['playerId'], $input->entry->type, $input->entry->id, $event['status']);
        }

        return $sheet;
    }

    private function resolveRecordableBranch(AttendanceEntryRef $ref, bool $allowEarlyWindow = false): int
    {
        $model = $ref->type === 'session'
            ? TrainingSession::query()->findOrFail($ref->id)
            : Fixture::query()->findOrFail($ref->id);

        if ($model->cancelled_at !== null) {
            throw AttendanceNotRecordable::cancelled();
        }

        if (! $allowEarlyWindow) {
            $startsAt = $model instanceof TrainingSession ? $model->starts_at : $model->kickoff_at;
            if ($startsAt->gt(now())) {
                throw AttendanceNotRecordable::notStarted();
            }
        }

        return $model->branch_id ?? (int) $this->currentBranch->id();
    }

    /** @param  list<array{playerId: int, status: AttendanceStatus}>  $events */
    private function updateExistingSheet(AttendanceSheet $sheet, AttendanceInput $input, array &$events): AttendanceSheet
    {
        if ($input->expectedVersion !== null && $sheet->version !== $input->expectedVersion) {
            $actor = $sheet->editor->name ?? $sheet->recorder->name ?? '—';
            throw new StaleAttendanceSheet($actor);
        }

        $records = $sheet->records()->get()->keyBy('player_id');
        $this->assertExactPlayers($records->keys()->all(), array_keys($input->statuses));

        foreach ($input->statuses as $playerId => $newStatus) {
            $record = $records->get($playerId);
            if ($record === null || $record->status === $newStatus) {
                continue;
            }
            $record->update(['status' => $newStatus]);
            if ($newStatus !== AttendanceStatus::Present) {
                $events[] = ['playerId' => (int) $playerId, 'status' => $newStatus];
            }
        }

        $updates = ['version' => $sheet->version + 1];
        if ($input->recordedVia === RecordedVia::Dashboard) {
            $updates['edited_by'] = $input->recordedBy;
            $updates['edited_at'] = now();
        }

        $sheet->update($updates);

        return $sheet->refresh();
    }

    /** @param  list<array{playerId: int, status: AttendanceStatus}>  $events */
    private function createNewSheet(AttendanceInput $input, int $branchId, array &$events): AttendanceSheet
    {
        $expectedIds = $this->expectedAttendees->forRef($input->entry)->pluck('id')->all();
        $this->assertExactPlayers($expectedIds, array_keys($input->statuses));

        $sheet = AttendanceSheet::query()->create([
            'branch_id' => $branchId,
            'attendable_type' => $input->entry->type,
            'attendable_id' => $input->entry->id,
            'recorded_by' => $input->recordedBy,
            'recorded_via' => $input->recordedVia,
            'recorded_at' => now(),
            'version' => 1,
        ]);

        foreach ($input->statuses as $playerId => $status) {
            AttendanceRecord::query()->create([
                'sheet_id' => $sheet->id,
                'player_id' => (int) $playerId,
                'status' => $status,
            ]);
            if ($status !== AttendanceStatus::Present) {
                $events[] = ['playerId' => (int) $playerId, 'status' => $status];
            }
        }

        return $sheet;
    }

    /**
     * @param  list<int>  $expectedIds
     * @param  list<int|string>  $givenIds
     */
    private function assertExactPlayers(array $expectedIds, array $givenIds): void
    {
        $expected = array_values(array_unique(array_map('intval', $expectedIds)));
        $given = array_values(array_unique(array_map('intval', $givenIds)));
        sort($expected);
        sort($given);

        if ($expected !== $given) {
            throw AttendanceNotRecordable::invalidPlayers();
        }
    }
}
