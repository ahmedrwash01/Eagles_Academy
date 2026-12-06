<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Exceptions\ReminderCooldownException;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Queries\LateSubscriptions;

final readonly class RemindLateSubscriptions
{
    public function __construct(
        private LateSubscriptions $lateSubscriptions,
        private RemindSubscription $remind,
    ) {}

    /**
     * @return array{queued: int, skipped: int}
     */
    public function execute(): array
    {
        $queued = 0;
        $skipped = 0;

        foreach ($this->lateSubscriptions->baseQuery()->get() as $subscription) {
            /** @var Subscription $subscription */
            try {
                $this->remind->execute($subscription);
                $queued++;
            } catch (ReminderCooldownException) {
                $skipped++;
            }
        }

        return ['queued' => $queued, 'skipped' => $skipped];
    }
}
