<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\PaymentConfirmed;
use App\Modules\Billing\Exceptions\PaymentNotConfirmable;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\BillingCalendar;
use App\Modules\Billing\Services\SiblingDiscount;
use App\Modules\Billing\Support\PaymentStateMachine;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Actions\ActivatePlayer;
use App\Modules\Players\Actions\ReactivatePlayer;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\SuspensionSource;
use App\Modules\Players\Exceptions\PlayerCannotBeActivated;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Facades\DB;

final readonly class ConfirmPayment
{
    public function __construct(
        private BillingCalendar $calendar,
        private SiblingDiscount $siblingDiscount,
        private SubscriptionRules $subscriptionRules,
        private ActivatePlayer $activatePlayer,
        private ReactivatePlayer $reactivatePlayer,
    ) {}

    /**
     * @return array{payment: Payment, activated: bool, activationError: ?string}
     */
    public function execute(Payment $payment, ?int $confirmedByUserId = null, bool $activatePlayer = false): array
    {
        if (! PaymentStateMachine::canTransition($payment->status, PaymentStatus::Confirmed)) {
            throw PaymentNotConfirmable::notPending();
        }
        if ($payment->expires_at !== null && $payment->expires_at->isPast()) {
            throw PaymentNotConfirmable::expired();
        }

        $result = DB::transaction(function () use ($payment, $confirmedByUserId, $activatePlayer): array {
            $now = now();
            $payment->forceFill([
                'status' => PaymentStatus::Confirmed,
                'paid_at' => $now,
                'confirmed_by' => $confirmedByUserId,
            ])->save();

            $activated = false;
            $activationError = null;
            $player = $payment->player_id !== null ? Player::withoutBranchScope()->find($payment->player_id) : null;

            if ($payment->purpose === PaymentPurpose::Subscription && $player !== null) {
                $this->markSubscriptionPaid($payment, $player);
            } elseif ($payment->purpose === PaymentPurpose::Registration && $player !== null) {
                $this->createFirstPeriod($payment, $player);
                if ($activatePlayer && $player->status === PlayerStatus::Pending) {
                    try {
                        $this->activatePlayer->execute($player);
                        $activated = true;
                    } catch (PlayerCannotBeActivated $e) {
                        $activationError = $e->getMessage();
                    }
                }
            }

            if ($player !== null) {
                $player->refresh();
                $this->maybeReactivateBillingSuspended($player);
            }

            return ['payment' => $payment->refresh(), 'activated' => $activated, 'activationError' => $activationError];
        });

        PaymentConfirmed::dispatch($payment->id, $payment->branch_id, $payment->player_id, $payment->purpose->value, $result['activated']);

        return $result;
    }

    private function markSubscriptionPaid(Payment $payment, Player $player): void
    {
        $sub = Subscription::query()->where('payment_id', $payment->id)->first()
            ?? Subscription::query()->where('player_id', $player->id)->where('status', SubscriptionStatus::Unpaid)->orderBy('due_on')->first();

        $sub?->forceFill(['status' => SubscriptionStatus::Paid, 'payment_id' => $payment->id])->save();
    }

    private function createFirstPeriod(Payment $payment, Player $player): void
    {
        $plan = ($payment->plan_id !== null ? SubscriptionPlan::query()->find($payment->plan_id) : null)
            ?? SubscriptionPlan::query()->where('is_active', true)->orderBy('duration_months')->firstOrFail();

        $dates = $this->calendar->firstPeriod(now(), $plan);
        $pricing = $this->siblingDiscount->forPlayer($player, $plan->price);

        Subscription::query()->create([
            'player_id' => $player->id, 'plan_id' => $plan->id,
            'period_start' => $dates['period_start'], 'period_end' => $dates['period_end'], 'due_on' => $dates['due_on'],
            'amount' => $pricing['net'], 'discount_amount' => $pricing['discount'],
            'status' => SubscriptionStatus::Paid, 'payment_id' => $payment->id,
        ]);
    }

    private function maybeReactivateBillingSuspended(Player $player): void
    {
        if ($player->status !== PlayerStatus::Suspended || $player->suspension_source !== SuspensionSource::Billing) {
            return;
        }

        $stillOverdue = Subscription::query()->where('player_id', $player->id)->where('status', SubscriptionStatus::Unpaid)->get()
            ->contains(fn (Subscription $s): bool => $this->subscriptionRules->isOverdueForSuspension($s));

        if (! $stillOverdue) {
            $this->reactivatePlayer->execute($player);
        }
    }
}
