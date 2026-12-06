<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Console;

use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Jobs\DispatchNotificationJob;
use App\Modules\Notifications\Models\AppNotification;
use Illuminate\Console\Command;

final class SendScheduledNotificationsCommand extends Command
{
    protected $signature = 'notifications:send-scheduled';

    protected $description = 'Queue due scheduled notifications';

    public function handle(): int
    {
        $due = AppNotification::withoutBranchScope()
            ->where('status', NotificationStatus::Scheduled->value)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($due as $notification) {
            $notification->update(['status' => NotificationStatus::Queued]);
            DispatchNotificationJob::dispatch($notification->id);
        }

        $this->info("Queued {$due->count()} scheduled notifications.");

        return self::SUCCESS;
    }
}
