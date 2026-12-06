<?php

declare(strict_types=1);

namespace App\Modules\Training;

use App\Modules\Training\Console\TrainingRemindersCommand;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Notifications\ScheduleChangedRule;
use App\Modules\Training\Notifications\TrainingReminderRule;
use App\Modules\Training\Sections\PitchesSection;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

final class TrainingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(PitchesSection::class, 'academy.sections');
        $this->app->tag([TrainingReminderRule::class, ScheduleChangedRule::class], 'notifications.rules');
        $this->commands([TrainingRemindersCommand::class]);
    }

    public function boot(): void
    {
        Relation::enforceMorphMap([
            'session' => TrainingSession::class,
            'fixture' => Fixture::class,
        ]);

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(TrainingRemindersCommand::class)->everyFiveMinutes()->withoutOverlapping();
        });
    }
}
