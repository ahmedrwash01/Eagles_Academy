<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\BillingCalendar;
use App\Modules\Billing\Services\BillingRulesProvider;
use App\Modules\Billing\Services\SiblingDiscount;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use Carbon\CarbonImmutable;

final readonly class GenerateRenewals
{
    public function __construct(
        private BillingCalendar $calendar,
        private BillingRulesProvider $rulesProvider,
        private SiblingDiscount $siblingDiscount,
    ) {}

    public function execute(): int
    {
        $rules = $this->rulesProvider->get();
        $horizon = CarbonImmutable::today()->addDays($rules->renewalGenerateDaysBefore)->toDateString();
        $created = 0;

        $players = Player::withoutBranchScope()
            ->where('status', PlayerStatus::Active)
            ->get();

        foreach ($players as $player) {
            /** @var Subscription|null $latest */
            $latest = Subscription::query()
                ->where('player_id', $player->id)
                ->where('status', '!=', SubscriptionStatus::Cancelled)
                ->with('plan')
                ->orderByDesc('period_end')
                ->first();

            if ($latest === null || $latest->period_end->toDateString() > $horizon) {
                continue;
            }

            $nextDates = $this->calendar->nextPeriod($latest, $latest->plan);
            $exists = Subscription::query()
                ->where('player_id', $player->id)
                ->where('status', '!=', SubscriptionStatus::Cancelled)
                ->whereDate('period_start', '>=', $nextDates['period_start']->toDateString())
                ->exists();

            if ($exists) {
                continue;
            }

            $pricing = $this->siblingDiscount->forPlayer($player, $latest->plan->price);

            Subscription::query()->create([
                'player_id' => $player->id,
                'plan_id' => $latest->plan_id,
                'period_start' => $nextDates['period_start'],
                'period_end' => $nextDates['period_end'],
                'due_on' => $nextDates['due_on'],
                'amount' => $pricing['net'],
                'discount_amount' => $pricing['discount'],
                'status' => SubscriptionStatus::Unpaid,
            ]);
            $created++;
        }

        return $created;
    }
}
