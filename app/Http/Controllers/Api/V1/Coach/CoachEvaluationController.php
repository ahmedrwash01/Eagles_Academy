<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Coach;

use App\Http\Api\V1\Support\CoachAccess;
use App\Http\Api\V1\Support\MobileUserPayload;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Actions\SaveRating;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Models\RatingCriterion;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Shared\Enums\RecordedVia;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class CoachEvaluationController
{
    public function pending(Request $request): JsonResponse
    {
        $coach = CoachAccess::resolveCoach($request);
        $teamIds = $coach->teams->pluck('id')->all();

        if ($teamIds === []) {
            return response()->json(['data' => []]);
        }

        $period = now('Africa/Cairo')->startOfMonth()->toDateString();
        $evaluatedPlayerIds = Rating::withoutBranchScope()
            ->whereDate('period', $period)
            ->pluck('player_id')
            ->all();

        $players = Player::withoutBranchScope()
            ->with('team')
            ->whereIn('team_id', $teamIds)
            ->where('status', PlayerStatus::Active)
            ->when($evaluatedPlayerIds !== [], static fn ($q) => $q->whereNotIn('id', $evaluatedPlayerIds))
            ->orderBy('name')
            ->get()
            ->map(static fn (Player $p): array => MobileUserPayload::playerSummary($p))
            ->all();

        return response()->json(['data' => $players]);
    }

    public function store(
        Request $request,
        SaveRating $saveRating,
        SettingsRepository $settings,
    ): JsonResponse {
        $coach = CoachAccess::resolveCoach($request);
        $teamIds = $coach->teams->pluck('id')->all();

        $nowCairo = CarbonImmutable::now('Africa/Cairo');
        $deadlineDay = min($settings->int(SettingKey::RatingDeadlineDay), $nowCairo->daysInMonth);
        if ($nowCairo->day > $deadlineDay) {
            throw ValidationException::withMessages([
                'period' => [app()->getLocale() === 'en'
                    ? 'The monthly evaluation deadline has passed.'
                    : 'انتهى الموعد النهائي لتقييمات هذا الشهر.'],
            ]);
        }

        $criteriaIds = RatingCriterion::query()
            ->whereNull('archived_at')
            ->pluck('id')
            ->map(static fn (int $id): string => (string) $id)
            ->all();

        $rules = [
            'player_id' => ['required'],
            'scores' => ['required', 'array', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
        foreach ($criteriaIds as $key) {
            $rules["scores.{$key}"] = ['required', 'integer', 'between:1,10'];
        }

        $validated = $request->validate($rules);

        $player = Player::withoutBranchScope()->findOrFail((int) $validated['player_id']);
        abort_if(! in_array($player->team_id, $teamIds, true), 403, app()->getLocale() === 'en'
            ? 'You can only evaluate players in your teams.'
            : 'يمكنك تقييم لاعبي فرقك فقط.');

        $scoresByCriterionId = [];
        foreach ($criteriaIds as $key) {
            $scoresByCriterionId[(int) $key] = (int) $validated['scores'][$key];
        }

        $rating = $saveRating->execute(
            player: $player,
            period: $nowCairo->startOfMonth(),
            scoresByCriterionId: $scoresByCriterionId,
            note: $validated['note'] ?? null,
            updatedByUserId: (int) $request->user()?->getKey(),
            via: RecordedVia::CoachApp,
        );

        return response()->json([
            'data' => [
                'id' => (string) $rating->id,
                'player_id' => (string) $player->id,
                'overall' => round((float) $rating->average, 1),
            ],
        ], 201);
    }
}
