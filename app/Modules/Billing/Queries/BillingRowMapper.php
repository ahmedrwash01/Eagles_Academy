<?php

declare(strict_types=1);

namespace App\Modules\Billing\Queries;

use App\Modules\Billing\DTOs\BillingRow;
use App\Modules\Billing\Enums\BillingRowState;
use App\Modules\Billing\Enums\BillingRowType;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\SuspensionSource;
use Carbon\CarbonImmutable;

final readonly class BillingRowMapper
{
    public function __construct(private SubscriptionRules $rules) {}

    public function fromPayment(Payment $p): BillingRow
    {
        $state = match (true) {
            $p->status === PaymentStatus::AwaitingProof => BillingRowState::AwaitingProof,
            $p->status === PaymentStatus::UnderReview => BillingRowState::UnderReview,
            $p->status === PaymentStatus::Rejected => BillingRowState::ProofRejected,
            $p->status === PaymentStatus::Expired => BillingRowState::Expired,
            $p->status === PaymentStatus::Cancelled => BillingRowState::Cancelled,
            $p->status === PaymentStatus::Pending => BillingRowState::AwaitingConfirmation,
            $p->purpose === PaymentPurpose::Registration && $p->player?->status === PlayerStatus::Pending => BillingRowState::AwaitingActivation,
            default => BillingRowState::Paid,
        };
        $label = $p->description ?: __($p->purpose->labelKey()).($p->plan ? ' - '.$p->plan->name : '');

        return new BillingRow(
            type: BillingRowType::Payment,
            id: $p->id,
            playerId: (int) $p->player_id,
            playerName: $p->player->name ?? '—',
            itemLabel: $label,
            amount: (string) $p->amount,
            discountAmount: '0.00',
            method: $p->method,
            date: CarbonImmutable::instance($p->paid_at ?? $p->submitted_at ?? $p->created_at ?? now()),
            state: $state,
            paymentAccountLabel: $p->paymentAccount?->provider_label,
            paymentId: $p->id,
            isRegistration: $p->purpose === PaymentPurpose::Registration,
        );
    }

    public function fromSubscription(Subscription $s): BillingRow
    {
        $isLate = $this->rules->isLate($s);
        $isSuspendedLate = $isLate && $s->player->status === PlayerStatus::Suspended && $s->player->suspension_source === SuspensionSource::Billing;
        $state = $isSuspendedLate ? BillingRowState::SuspendedLate : ($isLate ? BillingRowState::Late : BillingRowState::AwaitingConfirmation);

        return new BillingRow(
            type: BillingRowType::Subscription,
            id: $s->id,
            playerId: $s->player_id,
            playerName: $s->player->name,
            itemLabel: $s->plan->name.' ('.$s->period_start->format('M Y').')',
            amount: (string) $s->amount,
            discountAmount: (string) $s->discount_amount,
            method: null,
            date: CarbonImmutable::instance($s->due_on),
            state: $state,
            daysLate: $isLate ? $this->rules->daysLate($s) : 0,
            subscriptionId: $s->id,
            cooldownActive: $s->last_reminded_at !== null && $s->last_reminded_at->gt(now()->subHours(24)),
        );
    }

    public function fromFreeze(SubscriptionFreeze $f): BillingRow
    {
        return new BillingRow(
            type: BillingRowType::Freeze,
            id: $f->id,
            playerId: $f->player_id,
            playerName: $f->player->name,
            itemLabel: $f->subscription->plan->name,
            amount: (string) $f->subscription->amount,
            discountAmount: (string) $f->subscription->discount_amount,
            method: null,
            date: CarbonImmutable::instance($f->starts_on),
            state: BillingRowState::Frozen,
            frozenUntil: CarbonImmutable::instance($f->ends_on),
            freezeReason: $f->reason,
            subscriptionId: $f->subscription_id,
        );
    }
}
