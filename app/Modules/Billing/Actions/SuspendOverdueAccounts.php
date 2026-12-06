<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Actions\SuspendPlayer;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\SuspensionSource;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Builder;

final readonly class SuspendOverdueAccounts
{
    public function __construct(
        private SubscriptionRules $rules,
        private SuspendPlayer $suspendPlayer,
    ) {}

    public function execute(): int
    {
        $cutoff = $this->rules->overdueSuspensionCutoffDate()->toDateString();

        $playerIds = Subscription::query()
            ->select('player_id')
            ->where('status', SubscriptionStatus::Unpaid)
            ->whereDate('due_on', '<', $cutoff)
            ->whereDoesntHave('payment', static fn (Builder $q): Builder => $q->where('status', PaymentStatus::Pending))
            ->distinct()
            ->pluck('player_id');

        if ($playerIds->isEmpty()) {
            return 0;
        }

        $players = Player::withoutBranchScope()
            ->whereIn('id', $playerIds)
            ->where('status', PlayerStatus::Active)
            ->get();

        $suspended = 0;
        foreach ($players as $player) {
            $this->suspendPlayer->execute(
                $player,
                __('billing::messages.auto_suspend_reason'),
                SuspensionSource::Billing,
            );
            $suspended++;
        }

        return $suspended;
    }
}
