<?php

declare(strict_types=1);

namespace App\Modules\Coaches;

use App\Modules\Coaches\Contracts\CoachCardMetric;
use App\Modules\Coaches\Metrics\PlayersMetric;
use App\Modules\Coaches\Metrics\SessionsPerWeekMetric;
use App\Modules\Coaches\Services\CoachMetricRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class CoachesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([
            PlayersMetric::class,
            SessionsPerWeekMetric::class,
        ], CoachCardMetric::class);

        $this->app->bind(CoachMetricRegistry::class, function (Application $app): CoachMetricRegistry {
            /** @var iterable<CoachCardMetric> $metrics */
            $metrics = $app->tagged(CoachCardMetric::class);

            return new CoachMetricRegistry($metrics);
        });
    }
}
