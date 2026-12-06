<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\PlayerAccess;
use App\Modules\Academy\Models\Competition;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\PlayerTransfer;
use App\Modules\Players\Support\PlayerAge;
use App\Modules\Ratings\Models\Rating;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PlayerProfileController
{
    public function show(Request $request, string $playerId): JsonResponse
    {
        $player = PlayerAccess::resolveOwnedPlayer($request, $playerId);
        $player->loadMissing(['kitDeliveries', 'transfers']);

        $kitTotal = $player->kitDeliveries->count();
        $kitReceived = $kitTotal > 0
            && $player->kitDeliveries->every(static fn (KitDelivery $k): bool => $k->delivered_at !== null);

        $sessionsAttended = AttendanceRecord::query()
            ->where('player_id', $player->id)
            ->where('status', AttendanceStatus::Present)
            ->count();

        $lastRating = Rating::withoutBranchScope()
            ->where('player_id', $player->id)
            ->orderByDesc('period')
            ->value('average');

        $tournamentsCount = $player->team_id !== null
            ? Competition::query()->whereHas('teams', static fn ($q) => $q->where('teams.id', $player->team_id))->count()
            : 0;

        $transfers = $player->transfers
            ->sortByDesc('occurred_on')
            ->values()
            ->map(static fn (PlayerTransfer $transfer): array => [
                'title' => $transfer->title,
                'subtitle' => $transfer->details ?? '',
                'date' => $transfer->occurred_on->toDateString(),
            ])
            ->all();

        return response()->json([
            'data' => [
                'id' => (string) $player->id,
                'name' => $player->name,
                'number' => $player->jersey_number,
                'position' => $player->position?->value,
                'age' => PlayerAge::years($player->birth_date),
                'team' => $player->team?->name,
                'branch' => $player->branch?->name,
                'coach' => $player->team?->coach?->name,
                'kit_size' => $player->kit_size,
                'kit_received' => $kitReceived,
                'address' => $player->guardian?->address,
                'joined_at' => $player->joined_at?->copy()->timezone('Africa/Cairo')->toDateString(),
                'account_status' => PlayerAccess::mapStatus($player->status),
                'stats' => [
                    'sessions' => $sessionsAttended,
                    'last_rating' => $lastRating !== null ? round((float) $lastRating, 1) : null,
                    'tournaments' => $tournamentsCount,
                ],
                'transfers' => $transfers,
            ],
        ]);
    }
}
