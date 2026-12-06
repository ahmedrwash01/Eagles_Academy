<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Actions\EndDueFreezes;
use Illuminate\Console\Command;

final class EndFreezesCommand extends Command
{
    protected $signature = 'billing:end-freezes';

    protected $description = 'Automatically unfreeze subscriptions whose freeze period has ended';

    public function handle(EndDueFreezes $action): int
    {
        $count = $action->execute();
        $this->info("Ended {$count} due freezes.");

        return self::SUCCESS;
    }
}
