<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Actions;

use App\Modules\Ratings\Events\RatingPublished;
use App\Modules\Ratings\Models\Rating;

final class PublishRating
{
    public function execute(Rating $rating): Rating
    {
        if ($rating->published_at === null) {
            $rating->update(['published_at' => now()]);
            RatingPublished::dispatch($rating->id, $rating->player_id);
        }

        return $rating->refresh();
    }
}
