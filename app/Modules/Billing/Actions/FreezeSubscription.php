<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\SubscriptionFrozen;
use App\Modules\Billing\Exceptions\FreezeNotAllowed;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Billing\Services\BillingRulesProvider;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class FreezeSubscription
{
    public function __construct(private BillingRulesProvider $rulesProvider) {}

    public function execute(Player $player, FreezeReason $reason, int $days, ?int $createdByUserId = null): SubscriptionFreeze
    {
        if ($player->status !== PlayerStatus::Active) {
            throw FreezeNotAllowed::notActive();
        }

        $rules = $this->rulesProvider->get();
        if ($days < 1 || $days > $rules->freezeMaxDays) {
            throw FreezeNotAllowed::exceedsMaxDays($rules->freezeMaxDays);
        }

        $subscription = Subscription::query()
            ->where('player_id', $player->id)
            ->whereIn('status', [SubscriptionStatus::Paid, SubscriptionStatus::Unpaid])
            ->orderByDesc('period_end')
            ->first();

        if ($subscription === null) {
            throw FreezeNotAllowed::noCurrentSubscription();
        }

        $seasonStart = $this->seasonStart(CarbonImmutable::today(), $rules->seasonStartMonth);
        $usedInSeason = SubscriptionFreeze::query()
            ->where('player_id', $player->id)
            ->whereDate('starts_on', '>=', $seasonStart->toDateString())
            ->count();

        if ($usedInSeason >= $rules->freezesPerSeason) {
            throw FreezeNotAllowed::seasonLimitReached($rules->freezesPerSeason);
        }

        $startsOn = CarbonImmutable::today();
        $endsOn = $startsOn->addDays($days);

        $freeze = DB::transaction(function () use ($player, $subscription, $reason, $startsOn, $endsOn, $days, $createdByUserId): SubscriptionFreeze {
            $freeze = SubscriptionFreeze::query()->create([
                'subscription_id' => $subscription->id,
                'player_id' => $player->id,
                'reason' => $reason,
                'starts_on' => $startsOn->toDateString(),
                'ends_on' => $endsOn->toDateString(),
                'created_by' => $createdByUserId,
            ]);

            $prevStatus = $subscription->status;
            $subscription->forceFill([
                'frozen_from_status' => $prevStatus->value,
                'status' => SubscriptionStatus::Frozen,
                'period_end' => CarbonImmutable::instance($subscription->period_end)->addDays($days),
                'due_on' => $prevStatus === SubscriptionStatus::Unpaid
                    ? CarbonImmutable::instance($subscription->due_on)->addDays($days)
                    : $subscription->due_on,
            ])->save();

            $player->forceFill(['status' => PlayerStatus::Frozen])->save();

            return $freeze;
        });

        SubscriptionFrozen::dispatch($freeze->id, $subscription->id, $player->id, $reason->value, $endsOn->toDateString());

        return $freeze;
    }

    private function seasonStart(CarbonImmutable $today, int $startMonth): CarbonImmutable
    {
        $year = $today->month >= $startMonth ? $today->year : $today->year - 1;

        return CarbonImmutable::create($year, $startMonth, 1)->startOfDay();
    }
}
