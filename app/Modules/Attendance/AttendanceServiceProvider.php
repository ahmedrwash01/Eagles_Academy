<?php

declare(strict_types=1);

namespace App\Modules\Attendance;

use App\Modules\Attendance\Console\SendAttendanceRemindersCommand;
use App\Modules\Attendance\Notifications\AbsenceRule;
use App\Modules\Attendance\Notifications\AttendanceOverdueRule;
use App\Modules\Attendance\Profile\PlayerAttendanceSection;
use App\Modules\Attendance\Providers\AttendanceBadgeProvider;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Shared\Contracts\NavBadgeProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

final class AttendanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(AttendanceBadgeProvider::class, NavBadgeProvider::class);
        $this->app->tag(PlayerAttendanceSection::class, ProfileSection::class);
        $this->app->tag([AbsenceRule::class, AttendanceOverdueRule::class], 'notifications.rules');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SendAttendanceRemindersCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command('attendance:send-reminders')
                ->everyFifteenMinutes()
                ->withoutOverlapping();
        });
    }
}
