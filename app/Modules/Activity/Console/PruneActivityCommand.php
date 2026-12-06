<?php

declare(strict_types=1);

namespace App\Modules\Activity\Console;

use App\Modules\Activity\Models\ActivityEntry;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Console\Command;

final class PruneActivityCommand extends Command
{
    protected $signature = 'activity:prune';

    protected $description = 'Delete activity entries older than the configured retention period';

    public function handle(SettingsRepository $settings): int
    {
        $months = max(1, $settings->int(SettingKey::ActivityRetentionMonths));
        $cutoff = now()->subMonths($months);

        $deleted = ActivityEntry::query()
            ->where('occurred_at', '<', $cutoff)
            ->delete();

        $this->info("Pruned {$deleted} activity entries older than {$months} month(s).");

        return self::SUCCESS;
    }
}
