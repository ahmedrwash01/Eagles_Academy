<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Queries;

use App\Modules\Attendance\DTOs\AttendanceEntryRef;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Attendance\Services\ExpectedAttendees;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Collection;

final class AttendancePanelData
{
    public function __construct(private readonly ExpectedAttendees $expectedAttendees) {}

    /**
     * @return array<string, mixed>|null
     */
    public function forEntry(?AttendanceEntryRef $ref): ?array
    {
        if ($ref === null) {
            return null;
        }

        if ($ref->type === 'session') {
            $model = TrainingSession::query()->with(['team:id,name_ar,name_en', 'player:id,name'])->find($ref->id);
            if ($model === null) {
                return null;
            }
            $startsAt = $model->starts_at;
            $isCancelled = $model->cancelled_at !== null;
            $title = $model->team->name ?? ($model->player->name ?? '');
        } else {
            $model = Fixture::query()->with(['team:id,name_ar,name_en', 'opponentTeam:id,name_ar,name_en'])->find($ref->id);
            if ($model === null) {
                return null;
            }
            $startsAt = $model->kickoff_at;
            $isCancelled = $model->cancelled_at !== null;
            $title = trim("{$model->team->name} × {$model->opponentLabel()}");
        }

        $sheet = AttendanceSheet::query()
            ->with(['recorder:id,name', 'editor:id,name', 'records.player:id,name,jersey_number,position'])
            ->where('attendable_type', $ref->type)
            ->where('attendable_id', $ref->id)
            ->first();

        $rows = $sheet !== null
            ? $this->rowsFromSheet($sheet)
            : $this->rowsFromExpected($this->expectedAttendees->forRef($ref));

        return [
            'ref' => $ref,
            'refKey' => $ref->key(),
            'title' => $title,
            'startsAt' => $startsAt,
            'sheet' => $sheet,
            'isRecordable' => ! $isCancelled && $startsAt->lte(now()),
            'isCancelled' => $isCancelled,
            'rows' => $rows,
        ];
    }

    /**
     * @return Collection<int, array{playerId: int, name: string, jersey: ?int, status: AttendanceStatus}>
     */
    private function rowsFromSheet(AttendanceSheet $sheet): Collection
    {
        return $sheet->records->map(static fn (AttendanceRecord $r): array => [
            'playerId' => $r->player_id,
            'name' => $r->player->name,
            'jersey' => $r->player->jersey_number,
            'status' => $r->status,
        ])->values();
    }

    /**
     * @param  Collection<int, Player>  $players
     * @return Collection<int, array{playerId: int, name: string, jersey: ?int, status: AttendanceStatus}>
     */
    private function rowsFromExpected(Collection $players): Collection
    {
        return $players->map(static fn ($player): array => [
            'playerId' => $player->id,
            'name' => $player->name,
            'jersey' => $player->jersey_number,
            'status' => AttendanceStatus::Present,
        ])->values();
    }
}
