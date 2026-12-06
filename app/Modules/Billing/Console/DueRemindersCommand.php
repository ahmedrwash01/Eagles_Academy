<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Actions\SendDueReminders;
use Illuminate\Console\Command;

final class DueRemindersCommand extends Command
{
    protected $signature = 'billing:send-due-reminders';

    protected $description = 'Dispatch due-soon and due-day reminders for unpaid subscriptions';

    public function handle(SendDueReminders $action): int
    {
        $counts = $action->execute();
        $this->info("Dispatched {$counts['before']} pre-due and {$counts['dueDay']} due-day reminders.");

        return self::SUCCESS;
    }
}
