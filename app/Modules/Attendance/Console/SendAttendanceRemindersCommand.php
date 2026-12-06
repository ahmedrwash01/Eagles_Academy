<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Console;

use App\Modules\Academy\Models\Branch;
use App\Modules\Attendance\Actions\SendAttendanceReminders;
use Illuminate\Console\Command;

final class SendAttendanceRemindersCommand extends Command
{
    protected $signature = 'attendance:send-reminders';

    protected $description = 'Dispatch overdue attendance reminders for unrecorded sessions and fixtures.';

    public function handle(SendAttendanceReminders $action): int
    {
        $total = 0;

        foreach (Branch::query()->where('is_active', true)->pluck('id') as $branchId) {
            session(['branch_id' => (int) $branchId]);
            $total += $action->execute();
        }

        $this->info("Dispatched {$total} attendance reminder(s).");

        return self::SUCCESS;
    }
}
