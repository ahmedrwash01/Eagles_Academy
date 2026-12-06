<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Actions\GenerateRenewals;
use Illuminate\Console\Command;

final class GenerateRenewalsCommand extends Command
{
    protected $signature = 'billing:generate-renewals';

    protected $description = 'Generate upcoming unpaid subscription renewal periods';

    public function handle(GenerateRenewals $action): int
    {
        $count = $action->execute();
        $this->info("Generated {$count} subscription renewals.");

        return self::SUCCESS;
    }
}
