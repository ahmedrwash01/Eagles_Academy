<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Actions\SuspendOverdueAccounts;
use Illuminate\Console\Command;

final class SuspendOverdueCommand extends Command
{
    protected $signature = 'billing:suspend-overdue';

    protected $description = 'Suspend active players with subscriptions overdue beyond the threshold';

    public function handle(SuspendOverdueAccounts $action): int
    {
        $count = $action->execute();
        $this->info("Suspended {$count} overdue accounts.");

        return self::SUCCESS;
    }
}
