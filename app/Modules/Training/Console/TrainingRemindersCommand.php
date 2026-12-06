<?php

declare(strict_types=1);

namespace App\Modules\Training\Console;

use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Events\TrainingReminderDue;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Console\Command;

final class TrainingRemindersCommand extends Command
{
    protected $signature = 'notifications:training-reminders';

    protected $description = 'Dispatch reminders for upcoming training sessions and fixtures';

    public function handle(SettingsRepository $settings): int
    {
        $hours = max(1, $settings->int(SettingKey::TrainingReminderHoursBefore));
        $from = now();
        $until = $from->copy()->addHours($hours);
        $count = 0;

        $sessions = TrainingSession::withoutBranchScope()
            ->notCancelled()
            ->whereBetween('starts_at', [$from, $until])
            ->pluck('id');

        foreach ($sessions as $id) {
            TrainingReminderDue::dispatch(ScheduleEntryKind::Training, (int) $id);
            $count++;
        }

        $fixtures = Fixture::withoutBranchScope()
            ->notCancelled()
            ->whereBetween('kickoff_at', [$from, $until])
            ->pluck('id');

        foreach ($fixtures as $id) {
            TrainingReminderDue::dispatch(ScheduleEntryKind::Match, (int) $id);
            $count++;
        }

        $this->info("Dispatched {$count} training reminders.");

        return self::SUCCESS;
    }
}
