<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Attendance\Services\ExpectedAttendees;
use App\Modules\Shared\Enums\RecordedVia;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Carbon;

final class DemoAttendanceSeeder
{
    public function seed(Branch $branch, User $owner): void
    {
        if (AttendanceSheet::withoutBranchScope()->where('branch_id', $branch->id)->exists()) {
            return;
        }

        $sessions = TrainingSession::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->whereNull('cancelled_at')
            ->where('ends_at', '<=', now())
            ->where('starts_at', '>=', now()->subWeeks(6))
            ->orderBy('starts_at')
            ->get();

        $recordable = $sessions->slice(0, max(0, $sessions->count() - 2))->values();
        $expected = app(ExpectedAttendees::class);

        foreach ($recordable as $idx => $session) {
            $players = $expected->forSession($session);
            if ($players->isEmpty()) {
                continue;
            }

            $edited = $idx % 4 === 0;
            $recordedAt = Carbon::instance($session->ends_at)->addMinutes(15);

            $sheet = AttendanceSheet::withoutBranchScope()->create([
                'branch_id' => $branch->id,
                'attendable_type' => 'session',
                'attendable_id' => $session->id,
                'recorded_by' => $session->coach->user_id ?? $owner->id,
                'recorded_via' => $idx % 3 === 0 ? RecordedVia::Dashboard : RecordedVia::CoachApp,
                'recorded_at' => $recordedAt,
                'edited_by' => $edited ? $owner->id : null,
                'edited_at' => $edited ? $recordedAt->copy()->addMinutes(30) : null,
                'version' => $edited ? 2 : 1,
            ]);

            foreach ($players as $pIdx => $player) {
                $mod = ($idx + $pIdx) % 25;
                $status = match (true) {
                    $mod === 0 => AttendanceStatus::Absent,
                    $mod === 1 || $mod === 2 => AttendanceStatus::Excused,
                    default => AttendanceStatus::Present,
                };

                AttendanceRecord::query()->create([
                    'sheet_id' => $sheet->id,
                    'player_id' => $player->id,
                    'status' => $status,
                ]);
            }
        }
    }
}
