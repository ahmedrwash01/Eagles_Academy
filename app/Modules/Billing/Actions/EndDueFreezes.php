<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Models\SubscriptionFreeze;

final readonly class EndDueFreezes
{
    public function __construct(private UnfreezeSubscription $unfreeze) {}

    public function execute(): int
    {
        $due = SubscriptionFreeze::query()
            ->whereNull('ended_at')
            ->whereDate('ends_on', '<=', now()->toDateString())
            ->get();

        $count = 0;
        foreach ($due as $freeze) {
            $this->unfreeze->execute($freeze, automatic: true);
            $count++;
        }

        return $count;
    }
}
