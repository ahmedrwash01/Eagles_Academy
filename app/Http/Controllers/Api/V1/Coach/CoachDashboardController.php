<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Coach;

use App\Http\Api\V1\Support\CoachAccess;
use App\Http\Api\V1\Support\MobileUserPayload;
use App\Modules\Attendance\Actions\SaveAttendance;
use App\Modules\Attendance\DTOs\AttendanceEntryRef;
use App\Modules\Attendance\DTOs\AttendanceInput;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Exceptions\AttendanceNotRecordable;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Shared\Enums\RecordedVia;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class CoachDashboardController
{
    public function today(Request $request): JsonResponse
    {
        $coach = CoachAccess::resolveCoach($request);
        $teamIds = $coach->teams->pluck('id')->all();
        $nowCairo = now('Africa/Cairo');
        $todayStart = $nowCairo->copy()->startOfDay()->utc();
        $todayEnd = $nowCairo->copy()->endOfDay()->utc();
        $isEn = app()->getLocale() === 'en';

        $sessions = TrainingSession::withoutBranchScope()
            ->with(['team', 'pitch'])
            ->where('coach_id', $coach->id)
            ->whereNull('cancelled_at')
            ->whereBetween('starts_at', [$todayStart, $todayEnd])
            ->orderBy('starts_at')
            ->get();

        $teamPlayerCounts = $teamIds === []
            ? collect()
            : Player::withoutBranchScope()
                ->whereIn('team_id', $teamIds)
                ->where('status', PlayerStatus::Active)
                ->selectRaw('team_id, count(*) as total')
                ->groupBy('team_id')
                ->pluck('total', 'team_id');

        $totalPlayers = (int) $teamPlayerCounts->sum();
        $period = $nowCairo->copy()->startOfMonth()->toDateString();

        $evaluatedCount = $teamIds === []
            ? 0
            : Rating::withoutBranchScope()
                ->whereDate('period', $period)
                ->whereHas('player', static fn ($q) => $q
                    ->whereIn('team_id', $teamIds)
                    ->where('status', PlayerStatus::Active))
                ->distinct('player_id')
                ->count('player_id');

        $nextMatch = $teamIds === []
            ? null
            : Fixture::withoutBranchScope()
                ->with('team')
                ->whereIn('team_id', $teamIds)
                ->whereNull('cancelled_at')
                ->where('kickoff_at', '>=', $nowCairo->copy()->utc())
                ->orderBy('kickoff_at')
                ->first();

        return response()->json([
            'data' => [
                'coach' => ['name' => $coach->name],
                'stats' => [
                    'sessions_today' => $sessions->count(),
                    'players' => $totalPlayers,
                    'pending_evaluations' => max(0, $totalPlayers - $evaluatedCount),
                ],
                'sessions' => $sessions->map(static fn (TrainingSession $session): array => [
                    'id' => (string) $session->id,
                    'team' => $session->team !== null ? $session->team->name : ($isEn ? 'Private' : 'تدريب خاص'),
                    'title' => match ($session->type) {
                        SessionType::Team => $session->team !== null ? $session->team->name : ($isEn ? 'Training' : 'تدريب'),
                        SessionType::Goalkeepers => $isEn ? 'Goalkeepers' : 'حراس المرمى',
                        SessionType::Private => $isEn ? 'Private training' : 'تدريب خاص',
                    },
                    'start' => $session->starts_at->copy()->timezone('Africa/Cairo')->toIso8601String(),
                    'pitch' => $session->pitch?->name,
                    'players_count' => $session->type === SessionType::Private
                        ? 1
                        : (int) ($teamPlayerCounts->get($session->team_id) ?? 0),
                ])->all(),
                'next_match' => $nextMatch === null ? null : [
                    'id' => (string) $nextMatch->id,
                    'title' => ($nextMatch->team !== null ? $nextMatch->team->name : 'Al-Nosour').' × '.($nextMatch->opponent ?? ''),
                    'date' => $nextMatch->kickoff_at->copy()->timezone('Africa/Cairo')->toIso8601String(),
                    'lineup_published' => $nextMatch->lineup_status === LineupStatus::Published,
                ],
            ],
        ]);
    }

    public function roster(Request $request, string $sessionId): JsonResponse
    {
        $coach = CoachAccess::resolveCoach($request);

        $session = TrainingSession::withoutBranchScope()
            ->with(['team', 'pitch'])
            ->findOrFail((int) $sessionId);

        abort_if($session->coach_id !== $coach->id, 403, app()->getLocale() === 'en'
            ? 'You are not assigned to this session.'
            : 'غير مصرح لك بالوصول لهذه الحصة.');

        $players = $session->type === SessionType::Private && $session->player_id !== null
            ? Player::withoutBranchScope()
                ->with('team')
                ->where('id', $session->player_id)
                ->where('status', PlayerStatus::Active)
                ->get()
            : Player::withoutBranchScope()
                ->with('team')
                ->where('team_id', $session->team_id)
                ->where('status', PlayerStatus::Active)
                ->orderBy('name')
                ->get();

        $sheet = AttendanceSheet::withoutBranchScope()
            ->where('attendable_type', 'session')
            ->where('attendable_id', $session->id)
            ->first();

        $marks = [];
        if ($sheet !== null) {
            foreach (AttendanceRecord::query()->where('sheet_id', $sheet->id)->get() as $record) {
                $marks[(string) $record->player_id] = $record->status->value;
            }
        }

        $isEn = app()->getLocale() === 'en';

        return response()->json([
            'data' => [
                'session' => [
                    'id' => (string) $session->id,
                    'team' => $session->team !== null ? $session->team->name : ($isEn ? 'Private' : 'تدريب خاص'),
                    'title' => match ($session->type) {
                        SessionType::Team => $session->team !== null ? $session->team->name : ($isEn ? 'Training' : 'تدريب'),
                        SessionType::Goalkeepers => $isEn ? 'Goalkeepers' : 'حراس المرمى',
                        SessionType::Private => $isEn ? 'Private training' : 'تدريب خاص',
                    },
                    'pitch' => $session->pitch?->name,
                ],
                'players' => $players->map(static fn (Player $p): array => MobileUserPayload::playerSummary($p))->all(),
                'marks' => (object) $marks,
            ],
        ]);
    }

    public function saveAttendance(
        Request $request,
        string $sessionId,
        SaveAttendance $saveAttendance,
    ): JsonResponse {
        $coach = CoachAccess::resolveCoach($request);

        $session = TrainingSession::withoutBranchScope()->findOrFail((int) $sessionId);
        abort_if($session->coach_id !== $coach->id, 403, app()->getLocale() === 'en'
            ? 'You are not assigned to this session.'
            : 'غير مصرح لك بتسجيل حضور هذه الحصة.');

        $nowCairo = now('Africa/Cairo');
        $startsUtcAsCairo = $session->starts_at->copy()->timezone('Africa/Cairo');
        $startsWallCairo = $session->starts_at->copy()->shiftTimezone('Africa/Cairo');

        $inWindow = ($nowCairo->gte($startsUtcAsCairo->copy()->subMinutes(30)) && $nowCairo->lte($startsUtcAsCairo->copy()->endOfDay()))
            || ($nowCairo->gte($startsWallCairo->copy()->subMinutes(30)) && $nowCairo->lte($startsWallCairo->copy()->endOfDay()));

        if (! $inWindow) {
            throw ValidationException::withMessages([
                'marks' => [app()->getLocale() === 'en'
                    ? 'Attendance can only be recorded from 30 minutes before start until the end of the same day.'
                    : 'يُسمح بتسجيل الحضور قبل الموعد بـ 30 دقيقة وحتى نهاية نفس اليوم فقط.'],
            ]);
        }

        $validated = $request->validate([
            'marks' => ['required_without:entries', 'array', 'min:1'],
            'marks.*' => ['required', 'in:present,absent'],
            'entries' => ['required_without:marks', 'array', 'min:1'],
            'entries.*.player_id' => ['required_with:entries', 'integer'],
            'entries.*.status' => ['required_with:entries', 'in:present,absent'],
        ]);

        $statuses = [];
        if (isset($validated['marks'])) {
            foreach ($validated['marks'] as $playerId => $mark) {
                $statuses[(int) $playerId] = AttendanceStatus::from((string) $mark);
            }
        } else {
            foreach ($validated['entries'] as $entry) {
                $statuses[(int) $entry['player_id']] = AttendanceStatus::from((string) $entry['status']);
            }
        }

        try {
            $saveAttendance->execute(new AttendanceInput(
                entry: new AttendanceEntryRef('session', $session->id),
                recordedBy: (int) $request->user()?->getKey(),
                recordedVia: RecordedVia::CoachApp,
                statuses: $statuses,
            ), allowEarlyWindow: true);
        } catch (AttendanceNotRecordable $e) {
            throw ValidationException::withMessages(['marks' => [$e->getMessage()]]);
        }

        return response()->json([
            'message' => app()->getLocale() === 'en' ? 'Attendance saved successfully.' : 'تم حفظ الحضور بنجاح.',
        ]);
    }
}
