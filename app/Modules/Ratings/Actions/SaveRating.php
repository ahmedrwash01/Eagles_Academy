<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Actions;

use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Events\RatingPublished;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Models\RatingScore;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Shared\Enums\RecordedVia;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class SaveRating
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * @param  array<int, int>  $scoresByCriterionId
     */
    public function execute(
        Player $player,
        CarbonImmutable $period,
        array $scoresByCriterionId,
        ?string $note,
        int $updatedByUserId,
        RecordedVia $via = RecordedVia::Dashboard,
    ): Rating {
        $periodDate = $period->startOfMonth()->toDateString();
        $publishNow = $this->settings->bool(SettingKey::RatingsPublishImmediately);

        $existing = Rating::withoutBranchScope()
            ->where('player_id', $player->id)
            ->whereDate('period', $periodDate)
            ->first();
        $wasPublished = $existing?->published_at !== null;

        $saved = DB::transaction(function () use ($player, $periodDate, $existing, $scoresByCriterionId, $note, $via, $publishNow, $updatedByUserId): Rating {

            $rating = $existing ?? Rating::withoutBranchScope()->create([
                'branch_id' => $player->branch_id,
                'player_id' => $player->id,
                'coach_id' => $player->team?->coach_id,
                'period' => $periodDate,
                'average' => '0.0',
                'note' => $note,
                'recorded_via' => $via,
                'updated_by' => $updatedByUserId,
                'published_at' => $publishNow ? now() : null,
            ]);

            foreach ($scoresByCriterionId as $criterionId => $score) {
                RatingScore::query()->updateOrCreate(
                    ['rating_id' => $rating->id, 'criterion_id' => (int) $criterionId],
                    ['score' => (int) $score],
                );
            }

            $average = (float) $rating->scores()->avg('score');

            $rating->update([
                'coach_id' => $player->team->coach_id ?? $rating->coach_id,
                'average' => number_format(round($average, 1), 1, '.', ''),
                'note' => $note,
                'recorded_via' => $via,
                'updated_by' => $updatedByUserId,
                'published_at' => $publishNow ? ($rating->published_at ?? now()) : $rating->published_at,
            ]);

            return $rating->refresh();
        });

        if (! $wasPublished && $saved->published_at !== null) {
            RatingPublished::dispatch($saved->id, $saved->player_id);
        }

        return $saved;
    }
}
