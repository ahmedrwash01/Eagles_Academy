<?php

declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\Modules\Access\Services\AccessService;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Services\WidgetRegistry;
use App\Modules\Dashboard\Widgets\FinanceStatsWidget;
use App\Modules\Dashboard\Widgets\KitsPendingWidget;
use App\Modules\Dashboard\Widgets\LateSubscriptionsWidget;
use App\Modules\Dashboard\Widgets\NewComplaintsWidget;
use App\Modules\Dashboard\Widgets\NextFixtureWidget;
use App\Modules\Dashboard\Widgets\PendingRegistrationsWidget;
use App\Modules\Dashboard\Widgets\PlayerStatsWidget;
use App\Modules\Dashboard\Widgets\RevenueChartWidget;
use App\Modules\Dashboard\Widgets\TodaySessionsWidget;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([
            PlayerStatsWidget::class,
            FinanceStatsWidget::class,
            RevenueChartWidget::class,
            TodaySessionsWidget::class,
            PendingRegistrationsWidget::class,
            LateSubscriptionsWidget::class,
            KitsPendingWidget::class,
            NextFixtureWidget::class,
            NewComplaintsWidget::class,
        ], DashboardWidget::class);

        $this->app->bind(WidgetRegistry::class, function (Application $app): WidgetRegistry {
            /** @var iterable<DashboardWidget> $widgets */
            $widgets = $app->tagged(DashboardWidget::class);

            return new WidgetRegistry(
                $app->make(AccessService::class),
                $widgets,
            );
        });
    }
}
