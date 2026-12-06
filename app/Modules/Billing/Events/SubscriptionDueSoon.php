<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class SubscriptionDueSoon
{
    use Dispatchable;

    public function __construct(
        public readonly int $subscriptionId,
        public readonly int $playerId,
        public readonly string $kind,
    ) {}
}
