<?php

declare(strict_types=1);

namespace App\Modules\Billing\Queries;

use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;

final readonly class SubscriptionStats
{
    public function __construct(
        private LateSubscriptions $lateSubscriptions,
        private ConfirmedPaymentTotals $paymentTotals,
    ) {}

    /**
     * @return array{
     *     paidCount: int,
     *     activePlayersCount: int,
     *     lateCount: int,
     *     lateAmount: string,
     *     awaitingCount: int,
     *     frozenCount: int,
     *     frozenReasons: array<string, int>,
     *     monthRevenue: float
     * }
     */
    public function fetch(): array
    {
        $today = now()->toDateString();

        $activePlayersCount = Player::query()
            ->where('status', PlayerStatus::Active)
            ->count();

        $paidCount = Subscription::query()
            ->where('status', SubscriptionStatus::Paid)
            ->whereDate('period_start', '<=', $today)
            ->whereDate('period_end', '>=', $today)
            ->whereHas('player', static fn ($q) => $q->where('status', PlayerStatus::Active))
            ->distinct('player_id')
            ->count('player_id');

        $awaitingCount = Payment::query()
            ->where(function ($q): void {
                $q->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::UnderReview->value])
                    ->orWhere(function ($q2): void {
                        $q2->where('status', PaymentStatus::Confirmed)
                            ->where('purpose', PaymentPurpose::Registration)
                            ->whereHas('player', static fn ($pq) => $pq->where('status', PlayerStatus::Pending));
                    });
            })
            ->count();

        $frozenReasons = SubscriptionFreeze::query()
            ->whereNull('ended_at')
            ->whereHas('player')
            ->selectRaw('reason, COUNT(*) as aggregate')
            ->groupBy('reason')
            ->pluck('aggregate', 'reason')
            ->map(static fn (mixed $v): int => (int) $v)
            ->all();

        $monthRevenue = $this->paymentTotals->sum(PaymentPurpose::Registration)
            + $this->paymentTotals->sum(PaymentPurpose::Subscription);

        return [
            'paidCount' => $paidCount,
            'activePlayersCount' => $activePlayersCount,
            'lateCount' => $this->lateSubscriptions->count(),
            'lateAmount' => $this->lateSubscriptions->totalDue(),
            'awaitingCount' => $awaitingCount,
            'frozenCount' => array_sum($frozenReasons),
            'frozenReasons' => $frozenReasons,
            'monthRevenue' => $monthRevenue,
        ];
    }
}
