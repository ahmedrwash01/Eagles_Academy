<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Actions\ExpirePendingPayments;
use Illuminate\Console\Command;

final class ExpirePaymentsCommand extends Command
{
    protected $signature = 'billing:expire-payments';

    protected $description = 'Mark pending payments past their expiry timestamp as expired';

    public function handle(ExpirePendingPayments $action): int
    {
        $count = $action->execute();
        $this->info("Expired {$count} pending payments.");

        return self::SUCCESS;
    }
}
