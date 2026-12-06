<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\LateSubscriptionReminderDue;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Console\Command;

final class LatePaymentRemindersCommand extends Command
{
    protected $signature = 'notifications:late-payment-reminders';

    protected $description = 'Send periodic late payment reminders for unpaid subscriptions';

    public function handle(SubscriptionRules $rules, SettingsRepository $settings): int
    {
        $interval = max(1, $settings->int(SettingKey::LateReminderIntervalDays));
        $subs = Subscription::query()
            ->where('status', SubscriptionStatus::Unpaid->value)
            ->with(['player:id,status', 'payment:id,status'])
            ->get();

        $dispatched = 0;
        foreach ($subs as $sub) {
            if ($sub->player?->status !== PlayerStatus::Active || ! $rules->isLate($sub)) {
                continue;
            }
            $daysLate = (int) $sub->due_on->diffInDays(today());
            $bucket = intdiv($daysLate, $interval);
            LateSubscriptionReminderDue::dispatch($sub->id, $sub->player_id, $bucket);
            $dispatched++;
        }

        $this->info("Dispatched {$dispatched} late payment reminders.");

        return self::SUCCESS;
    }
}
