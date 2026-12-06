<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\SubscriptionUnfrozen;
use App\Modules\Billing\Exceptions\FreezeNotAllowed;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Players\Enums\PlayerStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class UnfreezeSubscription
{
    public function execute(SubscriptionFreeze $freeze, bool $automatic = false): SubscriptionFreeze
    {
        if ($freeze->ended_at !== null) {
            throw FreezeNotAllowed::notFrozen();
        }

        $freeze->loadMissing(['subscription', 'player']);

        DB::transaction(function () use ($freeze, $automatic): void {
            $freeze->forceFill(['ended_at' => now()])->save();

            $unusedDays = $automatic
                ? 0
                : max(0, (int) CarbonImmutable::today()->diffInDays(CarbonImmutable::instance($freeze->ends_on)->startOfDay(), false));

            $sub = $freeze->subscription;
            $restored = SubscriptionStatus::tryFrom((string) $sub->frozen_from_status) ?? SubscriptionStatus::Unpaid;

            $sub->forceFill([
                'status' => $restored,
                'frozen_from_status' => null,
                'period_end' => CarbonImmutable::instance($sub->period_end)->subDays($unusedDays),
                'due_on' => $restored === SubscriptionStatus::Unpaid
                    ? CarbonImmutable::instance($sub->due_on)->subDays($unusedDays)
                    : $sub->due_on,
            ])->save();

            if ($freeze->player->status === PlayerStatus::Frozen) {
                $freeze->player->forceFill(['status' => PlayerStatus::Active])->save();
            }
        });

        SubscriptionUnfrozen::dispatch($freeze->id, $freeze->subscription_id, $freeze->player_id, $automatic);

        return $freeze->refresh();
    }
}
