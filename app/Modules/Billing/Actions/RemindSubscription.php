<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Events\SubscriptionReminderRequested;
use App\Modules\Billing\Exceptions\ReminderCooldownException;
use App\Modules\Billing\Models\Subscription;

final class RemindSubscription
{
    public function execute(Subscription $subscription): Subscription
    {
        if (
            $subscription->last_reminded_at !== null
            && $subscription->last_reminded_at->gt(now()->subHours(24))
        ) {
            throw new ReminderCooldownException(__('billing::messages.errors.reminder_cooldown'));
        }

        $subscription->forceFill(['last_reminded_at' => now()])->save();

        event(new SubscriptionReminderRequested($subscription));

        return $subscription;
    }
}
