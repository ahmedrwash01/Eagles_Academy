<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Database\Seeders;

use App\Modules\Notifications\Models\AutomaticNotificationSetting;
use App\Modules\Notifications\Services\AutomaticNotificationRegistry;
use Illuminate\Database\Seeder;

final class NotificationRuleSeeder extends Seeder
{
    public function run(AutomaticNotificationRegistry $registry): void
    {
        foreach ($registry->all() as $rule) {
            AutomaticNotificationSetting::query()->firstOrCreate(
                ['key' => $rule->key()],
                ['is_enabled' => true],
            );
        }
    }
}
