<?php

declare(strict_types=1);

namespace App\Modules\Billing\Support;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class SubscriptionRules
{
    public function __construct(
        private SettingsRepository $settings,
    ) {}

    public function graceDays(): int
    {
        return max(0, $this->settings->int(SettingKey::GraceDays));
    }

    public function autoSuspendDays(): int
    {
        return max(1, $this->settings->int(SettingKey::AutoSuspendDays));
    }

    public function lateCutoffDate(?CarbonInterface $today = null): CarbonImmutable
    {
        $reference = $today !== null ? CarbonImmutable::instance($today) : CarbonImmutable::today();

        return $reference->startOfDay()->subDays($this->graceDays());
    }

    public function overdueSuspensionCutoffDate(?CarbonInterface $today = null): CarbonImmutable
    {
        $reference = $today !== null ? CarbonImmutable::instance($today) : CarbonImmutable::today();

        return $reference->startOfDay()->subDays($this->autoSuspendDays());
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeLate(Builder $query, ?CarbonInterface $today = null): Builder
    {
        return $query
            ->where('status', SubscriptionStatus::Unpaid)
            ->whereDate('due_on', '<', $this->lateCutoffDate($today)->toDateString())
            ->whereDoesntHave('payment', static fn (Builder $q): Builder => $q->where(static function (Builder $sub): void {
                $sub->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::AwaitingProof->value, PaymentStatus::UnderReview->value])
                    ->orWhere(static fn (Builder $rej): Builder => $rej->where('status', PaymentStatus::Rejected->value)->where('expires_at', '>', now()));
            }));
    }

    public function hasInProgressPayment(Subscription $subscription): bool
    {
        $payment = $subscription->payment_id !== null ? $subscription->payment : null;
        if ($payment === null) {
            return false;
        }
        if (in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::AwaitingProof, PaymentStatus::UnderReview], true)) {
            return true;
        }

        return $payment->status === PaymentStatus::Rejected && $payment->expires_at !== null && $payment->expires_at->isFuture();
    }

    public function isLate(Subscription $subscription, ?CarbonInterface $today = null): bool
    {
        if ($subscription->status !== SubscriptionStatus::Unpaid || $this->hasInProgressPayment($subscription)) {
            return false;
        }

        $reference = $today !== null ? CarbonImmutable::instance($today) : CarbonImmutable::today();
        $deadline = CarbonImmutable::instance($subscription->due_on)->startOfDay()->addDays($this->graceDays());

        return $reference->startOfDay()->gt($deadline);
    }

    public function isOverdueForSuspension(Subscription $subscription, ?CarbonInterface $today = null): bool
    {
        if ($subscription->status !== SubscriptionStatus::Unpaid || $this->hasInProgressPayment($subscription)) {
            return false;
        }

        return $this->daysLate($subscription, $today) > $this->autoSuspendDays();
    }

    public function daysLate(Subscription $subscription, ?CarbonInterface $today = null): int
    {
        $reference = $today !== null ? CarbonImmutable::instance($today) : CarbonImmutable::today();
        $due = CarbonImmutable::instance($subscription->due_on)->startOfDay();

        return max(0, (int) $due->diffInDays($reference->startOfDay(), false));
    }
}
