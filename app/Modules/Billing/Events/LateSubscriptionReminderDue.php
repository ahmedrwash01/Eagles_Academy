<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class LateSubscriptionReminderDue
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly int $subscriptionId,
        public readonly int $playerId,
        public readonly int $bucket,
    ) {}
}
