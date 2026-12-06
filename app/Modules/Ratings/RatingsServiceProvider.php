<?php

declare(strict_types=1);

namespace App\Modules\Ratings;

use App\Modules\Coaches\Contracts\CoachCardMetric;
use App\Modules\Ratings\Metrics\PendingRatingsMetric;
use App\Modules\Ratings\Notifications\RatingPublishedRule;
use App\Modules\Ratings\Notifications\RatingReminderRule;
use Illuminate\Support\ServiceProvider;

final class RatingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(PendingRatingsMetric::class, CoachCardMetric::class);
        $this->app->tag([RatingPublishedRule::class, RatingReminderRule::class], 'notifications.rules');
    }
}
