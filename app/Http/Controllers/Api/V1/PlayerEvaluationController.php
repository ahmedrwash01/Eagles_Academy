<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\PlayerAccess;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Models\RatingScore;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PlayerEvaluationController
{
    public function __invoke(
        Request $request,
        string $playerId,
        SettingsRepository $settings,
    ): JsonResponse {
        $player = PlayerAccess::resolveOwnedPlayer($request, $playerId);
        PlayerAccess::assertActive($player);

        $ratings = Rating::withoutBranchScope()
            ->with(['coach', 'scores.criterion'])
            ->where('player_id', $player->id)
            ->whereNotNull('published_at')
            ->orderByDesc('period')
            ->limit(6)
            ->get();

        if ($ratings->isEmpty()) {
            return response()->json([
                'message' => app()->getLocale() === 'en'
                    ? 'No evaluation available yet.'
                    : 'لا يوجد تقييم منشور حتى الآن.',
            ], 404);
        }

        /** @var Rating $latest */
        $latest = $ratings->first();
        /** @var Rating|null $previous */
        $previous = $ratings->skip(1)->first();

        $showNote = $settings->bool(SettingKey::RatingsShowCoachNote);

        $skills = $latest->scores
            ->sortBy(static fn (RatingScore $s): int => $s->criterion !== null ? $s->criterion->sort_order : 0)
            ->values()
            ->map(static fn (RatingScore $s): array => [
                'key' => (string) $s->criterion_id,
                'name' => $s->criterion !== null ? $s->criterion->name : '',
                'score' => (float) $s->score,
            ])
            ->all();

        $trend = $ratings
            ->reverse()
            ->values()
            ->map(static fn (Rating $r): array => [
                'label' => $r->period->locale(app()->getLocale())->translatedFormat('M'),
                'score' => round((float) $r->average, 1),
            ])
            ->all();

        return response()->json([
            'data' => [
                'period' => $latest->period->locale(app()->getLocale())->translatedFormat('F Y'),
                'overall' => round((float) $latest->average, 1),
                'previous' => $previous !== null ? round((float) $previous->average, 1) : null,
                'coach' => $latest->coach !== null ? $latest->coach->name : $player->team?->coach?->name,
                'note' => $showNote ? $latest->note : null,
                'skills' => $skills,
                'trend' => $trend,
            ],
        ]);
    }
}
