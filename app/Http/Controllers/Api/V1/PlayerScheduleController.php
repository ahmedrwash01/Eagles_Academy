<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\PlayerAccess;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class PlayerScheduleController
{
    public function __invoke(Request $request, string $playerId): JsonResponse
    {
        $player = PlayerAccess::resolveOwnedPlayer($request, $playerId);
        PlayerAccess::assertActive($player);

        $validated = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $fromUtc = Carbon::createFromFormat('Y-m-d', (string) $validated['from'], 'Africa/Cairo')
            ->startOfDay()
            ->utc();
        $toUtc = Carbon::createFromFormat('Y-m-d', (string) $validated['to'], 'Africa/Cairo')
            ->endOfDay()
            ->utc();

        $sessions = TrainingSession::withoutBranchScope()
            ->with(['pitch', 'coach', 'team'])
            ->whereNull('cancelled_at')
            ->whereBetween('starts_at', [$fromUtc, $toUtc])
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

        $isEn = app()->getLocale() === 'en';

        $data = $sessions->map(static function (TrainingSession $session) use ($sheetsBySession, $marksBySheet, $isEn): array {
            $sheetId = $sheetsBySession->get($session->id);
            $status = $sheetId !== null ? $marksBySheet->get($sheetId) : null;

            return [
                'id' => (string) $session->id,
                'title' => match ($session->type) {
                    SessionType::Team => $session->team !== null ? $session->team->name : ($isEn ? 'Team training' : 'تدريب الفريق'),
                    SessionType::Goalkeepers => $isEn ? 'Goalkeepers' : 'حراس المرمى',
                    SessionType::Private => $isEn ? 'Private training' : 'تدريب خاص',
                },
                'start' => $session->starts_at->copy()->timezone('Africa/Cairo')->toIso8601String(),
                'duration_minutes' => (int) $session->starts_at->diffInMinutes($session->ends_at),
                'pitch' => $session->pitch?->name,
                'coach' => $session->coach?->name,
                'team' => $session->team?->name,
                'type' => match ($session->type) {
                    SessionType::Team, SessionType::Goalkeepers => 'training',
                    SessionType::Private => 'private',
                },
                'attendance' => $status !== null ? $status->value : 'upcoming',
            ];
        })->all();

        return response()->json(['data' => $data]);
    }
}
