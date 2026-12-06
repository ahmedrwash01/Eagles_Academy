<?php

declare(strict_types=1);

namespace App\Modules\Content;

use App\Modules\Content\Activity\NewsPublishedActivityRule;
use App\Modules\Content\Banners\NewsBannerTargetProvider;
use App\Modules\Content\Console\PublishScheduledNewsCommand;
use App\Modules\Content\Notifications\NewsPublishedRule;
use App\Modules\Content\Services\ContentTabRegistry;
use App\Modules\Content\Tabs\NewsTab;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class ContentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(NewsTab::class, 'content.tabs');
        $this->app->tag(NewsBannerTargetProvider::class, 'banners.targets');
        $this->app->tag(NewsPublishedRule::class, 'notifications.rules');
        $this->app->tag(NewsPublishedActivityRule::class, 'activity.rules');
        $this->app->singleton(
            ContentTabRegistry::class,
            static fn (Application $app): ContentTabRegistry => new ContentTabRegistry($app->tagged('content.tabs')),
        );
    }

    public function boot(): void
    {
        $this->commands([
            PublishScheduledNewsCommand::class,
        ]);

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command('content:publish-scheduled')
                ->everyMinute()
                ->withoutOverlapping();
        });
    }
}
