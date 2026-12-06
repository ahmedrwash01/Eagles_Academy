<?php

declare(strict_types=1);

namespace App\Modules\Tournaments;

use App\Modules\Tournaments\Listeners\SyncStandingsOnFixtureResult;
use App\Modules\Tournaments\Tabs\TournamentsTab;
use App\Modules\Training\Events\FixtureResultRecorded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class TournamentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(TournamentsTab::class, 'content.tabs');
    }

    public function boot(): void
    {
        Event::listen(FixtureResultRecorded::class, SyncStandingsOnFixtureResult::class);
    }
}
