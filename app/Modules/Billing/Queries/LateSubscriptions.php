<?php

declare(strict_types=1);

namespace App\Modules\Billing\Queries;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class LateSubscriptions
{
    public function __construct(
        private SubscriptionRules $rules,
    ) {}

    public function count(): int
    {
        return $this->baseQuery()->count();
    }

    public function totalDue(): string
    {
        $sum = (float) $this->baseQuery()->sum('amount');

        return number_format($sum, 2, '.', '');
    }

    public function latePlayerCount(): int
    {
        return Player::query()
            ->whereIn('id', $this->latePlayerIdsQuery())
            ->count();
    }

    /**
     * @return Builder<Subscription>
     */
    public function latePlayerIdsQuery(): Builder
    {
        $cutoff = $this->rules->lateCutoffDate()->toDateString();

        return Subscription::query()
            ->select('player_id')
            ->where('status', SubscriptionStatus::Unpaid)
            ->whereDate('due_on', '<', $cutoff)
            ->whereDoesntHave('payment', static fn (Builder $q): Builder => $q->where(static function (Builder $sub): void {
                $sub->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::AwaitingProof->value, PaymentStatus::UnderReview->value])
                    ->orWhere(static fn (Builder $rej): Builder => $rej->where('status', PaymentStatus::Rejected->value)->where('expires_at', '>', now()));
            }));
    }

    /**
     * @return Collection<int, Subscription>
     */
    public function latest(int $limit = 4): Collection
    {
        return $this->baseQuery()
            ->with('player:id,branch_id,name,status,suspension_source')
            ->orderBy('due_on')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Builder<Subscription>
     */
    public function baseQuery(): Builder
    {
        $cutoff = $this->rules->lateCutoffDate()->toDateString();

        return Subscription::query()
            ->where('status', SubscriptionStatus::Unpaid)
            ->whereDate('due_on', '<', $cutoff)
            ->whereDoesntHave('payment', static fn (Builder $q): Builder => $q->where('status', PaymentStatus::Pending))
            ->whereHas('player');
    }
}
