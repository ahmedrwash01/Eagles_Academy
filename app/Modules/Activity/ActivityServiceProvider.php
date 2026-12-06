<?php

declare(strict_types=1);

namespace App\Modules\Activity;

use App\Modules\Activity\Console\PruneActivityCommand;
use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\Services\ActivityRecorder;
use App\Modules\Activity\Services\ActivityRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class ActivityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ActivityRegistry::class, static function (Application $app): ActivityRegistry {
            /** @var iterable<ActivityRule> $rules */
            $rules = $app->tagged('activity.rules');

            return new ActivityRegistry($rules);
        });

        $this->app->singleton(ActivityRecorder::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                PruneActivityCommand::class,
            ]);

            $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
                $schedule->command('activity:prune')->monthly();
            });
        }

        /** @var ActivityRegistry $registry */
        $registry = $this->app->make(ActivityRegistry::class);

        foreach ($registry->eventClasses() as $eventClass) {
            Event::listen($eventClass, function (object $event): void {
                $this->app->make(ActivityRecorder::class)->record($event);
            });
        }
    }
}
