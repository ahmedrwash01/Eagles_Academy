<?php

declare(strict_types=1);

namespace App\Modules\Lineup;

use App\Modules\Lineup\Activity\LineupPublishedActivityRule;
use App\Modules\Lineup\Notifications\LineupPublishedRule;
use Illuminate\Support\ServiceProvider;

final class LineupServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(LineupPublishedRule::class, 'notifications.rules');
        $this->app->tag(LineupPublishedActivityRule::class, 'activity.rules');
    }
}
