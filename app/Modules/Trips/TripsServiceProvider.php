<?php

declare(strict_types=1);

namespace App\Modules\Trips;

use App\Modules\Trips\Activity\TripCancelledActivityRule;
use App\Modules\Trips\Banners\TripBannerTargetProvider;
use App\Modules\Trips\Console\OpenTripRegistrationsCommand;
use App\Modules\Trips\Ledger\TripLedgerContributor;
use App\Modules\Trips\Notifications\TripCancelledRule;
use App\Modules\Trips\Notifications\TripOpenRule;
use App\Modules\Trips\Pos\TripDueProvider;
use App\Modules\Trips\Pos\TripSaleHandler;
use App\Modules\Trips\Tabs\TripsTab;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

final class TripsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(TripsTab::class, 'content.tabs');
        $this->app->tag(TripBannerTargetProvider::class, 'banners.targets');
        $this->app->tag([TripOpenRule::class, TripCancelledRule::class], 'notifications.rules');
        $this->app->tag(TripCancelledActivityRule::class, 'activity.rules');
        $this->app->tag(TripSaleHandler::class, 'pos.sale_handlers');
        $this->app->tag(TripDueProvider::class, 'pos.due_providers');
        $this->app->tag(TripLedgerContributor::class, 'billing.player_ledger_contributors');
    }

    public function boot(): void
    {
        $this->commands([
            OpenTripRegistrationsCommand::class,
        ]);

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command('content:open-trip-registrations')
                ->everyMinute()
                ->withoutOverlapping();
        });
    }
}
