<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\PlayerAccess;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class PlayerAttendanceController
{
    public function __invoke(Request $request, string $playerId): JsonResponse
    {
        $player = PlayerAccess::resolveOwnedPlayer($request, $playerId);
        PlayerAccess::assertActive($player);

        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:2020,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
        ]);

        $year = (int) $validated['year'];
        $month = (int) $validated['month'];

        $startUtc = Carbon::create($year, $month, 1, 0, 0, 0, 'Africa/Cairo')->startOfMonth()->utc();
        $endUtc = Carbon::create($year, $month, 1, 0, 0, 0, 'Africa/Cairo')->endOfMonth()->utc();

        $sessions = TrainingSession::withoutBranchScope()
            ->whereNull('cancelled_at')
            ->whereBetween('starts_at', [$startUtc, $endUtc])
            ->where(static function ($query) use ($player): void {
                $query->where('player_id', $player->id);
                if ($player->team_id !== null) {
                    $query->orWhere('team_id', $player->team_id);
                }
            })
            ->orderBy('starts_at')
            ->get();

        $sessionIds = $sessions->pluck('id')->all();
        $sheetsBySession = $sessionIds === []
            ? collect()
            : AttendanceSheet::withoutBranchScope()
                ->where('attendable_type', 'session')
                ->whereIn('attendable_id', $sessionIds)
                ->pluck('id', 'attendable_id');

        $marksBySheet = $sheetsBySession->isEmpty()
            ? collect()
            : AttendanceRecord::query()
                ->where('player_id', $player->id)
                ->whereIn('sheet_id', $sheetsBySession->values()->all())
                ->pluck('status', 'sheet_id');

        $present = 0;
        $absent = 0;
        $excused = 0;
        $upcoming = 0;
        $records = [];

        foreach ($sessions as $session) {
            $sheetId = $sheetsBySession->get($session->id);
            $status = $sheetId !== null ? $marksBySheet->get($sheetId) : null;

            $statusValue = match ($status) {
                AttendanceStatus::Present => 'present',
                AttendanceStatus::Absent => 'absent',
                AttendanceStatus::Excused => 'excused',
                default => 'upcoming',
            };

            match ($statusValue) {
                'present' => $present++,
                'absent' => $absent++,
                'excused' => $excused++,
                'upcoming' => $upcoming++,
            };

            $records[] = [
                'date' => $session->starts_at->copy()->timezone('Africa/Cairo')->toDateString(),
                'status' => $statusValue,
            ];
        }

        return response()->json([
            'data' => [
                'year' => $year,
                'month' => $month,
                'present' => $present,
                'absent' => $absent,
                'excused' => $excused,
                'upcoming' => $upcoming,
                'records' => $records,
            ],
        ]);
    }
}
