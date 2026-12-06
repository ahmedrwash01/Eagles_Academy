<?php

declare(strict_types=1);

namespace App\Modules\Trips\Console;

use App\Modules\Trips\Actions\OpenDueTripRegistrations;
use Illuminate\Console\Command;

final class OpenTripRegistrationsCommand extends Command
{
    protected $signature = 'content:open-trip-registrations';

    protected $description = 'Notify when scheduled trip registration windows open';

    public function handle(OpenDueTripRegistrations $action): int
    {
        $count = $action->handle();
        $this->info("Opened registration for {$count} trips.");

        return self::SUCCESS;
    }
}
