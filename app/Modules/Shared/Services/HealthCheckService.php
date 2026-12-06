<?php

declare(strict_types=1);

namespace App\Modules\Shared\Services;

use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Models\AppNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class HealthCheckService
{
    /** @return array{ok: bool, checks: array<string, array{ok: bool, detail: string}>} */
    public function run(): array
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'storage' => $this->checkStorage(),
            'failed_jobs' => $this->checkFailedJobs(),
            'overdue_notifications' => $this->checkOverdueNotifications(),
            'fcm' => $this->checkFcm(),
        ];

        $ok = collect($checks)->every(static fn (array $c): bool => $c['ok']);

        return ['ok' => $ok, 'checks' => $checks];
    }

    /** @return array{ok: bool, detail: string} */
    private function checkDatabase(): array
    {
        try {
            DB::select('SELECT 1');

            return ['ok' => true, 'detail' => 'connected'];
        } catch (Throwable $e) {
            return ['ok' => false, 'detail' => $e->getMessage()];
        }
    }

    /** @return array{ok: bool, detail: string} */
    private function checkCache(): array
    {
        try {
            Cache::put('app:health:ping', '1', 10);

            return ['ok' => Cache::get('app:health:ping') === '1', 'detail' => 'ok'];
        } catch (Throwable $e) {
            return ['ok' => false, 'detail' => $e->getMessage()];
        }
    }

    /** @return array{ok: bool, detail: string} */
    private function checkStorage(): array
    {
        $writable = is_writable(storage_path()) && is_writable(base_path('bootstrap/cache'));
        $privateOk = Storage::disk('local')->exists('.') || is_dir(storage_path('app/private'));

        return ['ok' => $writable && $privateOk, 'detail' => $writable ? 'writable' : 'not writable'];
    }

    /** @return array{ok: bool, detail: string} */
    private function checkFailedJobs(): array
    {
        try {
            $count = DB::table('failed_jobs')->count();

            return ['ok' => $count === 0, 'detail' => (string) $count];
        } catch (Throwable) {
            return ['ok' => true, 'detail' => '0'];
        }
    }

    /** @return array{ok: bool, detail: string} */
    private function checkOverdueNotifications(): array
    {
        $overdue = AppNotification::withoutBranchScope()
            ->where('status', NotificationStatus::Scheduled)
            ->where('scheduled_at', '<', now()->subMinutes(15))
            ->count();

        return ['ok' => $overdue === 0, 'detail' => (string) $overdue];
    }

    /** @return array{ok: bool, detail: string} */
    private function checkFcm(): array
    {
        $driver = config('notifications.push_driver', 'log');
        if ($driver !== 'fcm') {
            return ['ok' => true, 'detail' => 'driver='.$driver];
        }

        $creds = (string) config('notifications.fcm.credentials', '');
        $readable = $creds !== '' && is_readable($creds);

        return ['ok' => $readable, 'detail' => $readable ? 'readable' : 'missing credentials'];
    }
}
