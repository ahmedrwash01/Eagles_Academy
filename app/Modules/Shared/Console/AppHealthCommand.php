<?php

declare(strict_types=1);

namespace App\Modules\Shared\Console;

use App\Modules\Shared\Services\HealthCheckService;
use Illuminate\Console\Command;

final class AppHealthCommand extends Command
{
    protected $signature = 'app:health';

    protected $description = 'Verify database, cache, storage, queue, and notification health';

    public function handle(HealthCheckService $health): int
    {
        $result = $health->run();

        foreach ($result['checks'] as $name => $check) {
            $status = $check['ok'] ? 'OK' : 'FAIL';
            $this->line(sprintf('[%s] %s: %s', $status, $name, $check['detail']));
        }

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
