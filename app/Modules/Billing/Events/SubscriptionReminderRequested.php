<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use App\Modules\Billing\Models\Subscription;

final readonly class SubscriptionReminderRequested
{
    public function __construct(
        public Subscription $subscription,
    ) {}
}
