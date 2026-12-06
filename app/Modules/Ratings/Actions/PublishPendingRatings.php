<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Actions;

use App\Modules\Ratings\Events\RatingPublished;
use App\Modules\Ratings\Models\Rating;
use Carbon\CarbonImmutable;

final class PublishPendingRatings
{
    public function execute(CarbonImmutable $period): int
    {
        $ratings = Rating::query()
            ->whereDate('period', $period->startOfMonth()->toDateString())
            ->whereNull('published_at')
            ->get(['id', 'player_id']);

        if ($ratings->isEmpty()) {
            return 0;
        }

        $count = Rating::query()
            ->whereIn('id', $ratings->pluck('id'))
            ->update(['published_at' => now()]);

        foreach ($ratings as $rating) {
            RatingPublished::dispatch($rating->id, $rating->player_id);
        }

        return $count;
    }
}
