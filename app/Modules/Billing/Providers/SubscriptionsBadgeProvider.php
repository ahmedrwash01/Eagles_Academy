<?php

declare(strict_types=1);

namespace App\Modules\Billing\Providers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Queries\LateSubscriptions;
use App\Modules\Shared\Contracts\NavBadgeProvider;

final readonly class SubscriptionsBadgeProvider implements NavBadgeProvider
{
    public function __construct(
        private LateSubscriptions $lateSubscriptions,
    ) {}

    public function counts(User $user): array
    {
        $underReview = Payment::query()->where('status', PaymentStatus::UnderReview)->count();

        return [
            PageKey::Subscriptions->value => $this->lateSubscriptions->count() + $underReview,
        ];
    }
}
