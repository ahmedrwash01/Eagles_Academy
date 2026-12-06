<?php

declare(strict_types=1);

namespace App\Modules\Billing\Queries;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionDisplay;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Support\SubscriptionRules;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final readonly class PlayerBillingStates
{
    public function __construct(
        private SubscriptionRules $rules,
    ) {}

    /**
     * @param  list<int>  $playerIds
     * @return array<int, array{state: SubscriptionDisplay, planName: ?string, periodEnd: ?Carbon}>
     */
    public function forPlayers(array $playerIds): array
    {
        $ids = array_values(array_unique(array_filter($playerIds)));
        if ($ids === []) {
            return [];
        }

        $subscriptions = Subscription::query()
            ->with('plan:id,name_ar,name_en')
            ->whereIn('player_id', $ids)
            ->orderByDesc('period_end')
            ->orderByDesc('id')
            ->get()
            ->groupBy('player_id');

        $cashPendingIds = Payment::query()
            ->whereIn('player_id', $ids)
            ->whereIn('purpose', [PaymentPurpose::Registration, PaymentPurpose::Subscription])
            ->where('method', PaymentMethod::Cash)
            ->where('status', PaymentStatus::Pending)
            ->pluck('player_id')
            ->flip()
            ->all();

        $result = [];
        foreach ($ids as $playerId) {
            /** @var Collection<int, Subscription> $playerSubs */
            $playerSubs = $subscriptions->get($playerId, collect());
            $result[$playerId] = $this->resolveForPlayer($playerSubs, isset($cashPendingIds[$playerId]));
        }

        return $result;
    }

    /**
     * @param  Collection<int, Subscription>  $subs
     * @return array{state: SubscriptionDisplay, planName: ?string, periodEnd: ?Carbon}
     */
    private function resolveForPlayer(Collection $subs, bool $hasCashPending): array
    {
        $late = $subs->first(fn (Subscription $sub): bool => $this->rules->isLate($sub));
        if ($late instanceof Subscription) {
            return [
                'state' => SubscriptionDisplay::Late,
                'planName' => $late->plan?->name,
                'periodEnd' => $late->period_end,
            ];
        }

        if ($hasCashPending) {
            return [
                'state' => SubscriptionDisplay::CashPending,
                'planName' => null,
                'periodEnd' => null,
            ];
        }

        $latest = $subs->first();
        if (! $latest instanceof Subscription) {
            return [
                'state' => SubscriptionDisplay::None,
                'planName' => null,
                'periodEnd' => null,
            ];
        }

        $display = match ($latest->status) {
            SubscriptionStatus::Paid => SubscriptionDisplay::Paid,
            SubscriptionStatus::Frozen => SubscriptionDisplay::Frozen,
            SubscriptionStatus::Unpaid => SubscriptionDisplay::NotPaid,
            SubscriptionStatus::Cancelled => SubscriptionDisplay::None,
        };

        return [
            'state' => $display,
            'planName' => $latest->plan?->name,
            'periodEnd' => $latest->period_end,
        ];
    }
}
