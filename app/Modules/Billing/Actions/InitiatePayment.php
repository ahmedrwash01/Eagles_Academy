<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use DomainException;
use Illuminate\Support\Facades\DB;

final readonly class InitiatePayment
{
    public function __construct(
        private RecordPayment $recordPayment,
    ) {}

    public function forSubscription(
        Subscription $subscription,
        PaymentMethod $method,
        PaymentSource $source,
        ?PaymentAccount $account = null,
    ): Payment {
        $player = Player::withoutBranchScope()->findOrFail($subscription->player_id);

        return DB::transaction(function () use ($subscription, $player, $method, $source, $account): Payment {
            $this->assertAccountMatchesBranch($account, $player->branch_id);

            $payment = $this->recordPayment->execute(
                purpose: PaymentPurpose::Subscription,
                amount: (string) $subscription->amount,
                method: $method,
                source: $source,
                player: $player,
                plan: $subscription->plan,
                account: $account,
            );

            $subscription->forceFill(['payment_id' => $payment->id])->save();

            return $payment;
        });
    }

    public function forRegistration(
        Player $player,
        SubscriptionPlan $plan,
        string $expectedAmount,
        PaymentMethod $method,
        PaymentSource $source,
        ?PaymentAccount $account = null,
    ): Payment {
        $this->assertAccountMatchesBranch($account, $player->branch_id);

        return $this->recordPayment->execute(
            purpose: PaymentPurpose::Registration,
            amount: $expectedAmount,
            method: $method,
            source: $source,
            player: $player,
            plan: $plan,
            account: $account,
        );
    }

    public function forPrivateBooking(
        PrivateBooking $booking,
        PaymentMethod $method,
        PaymentSource $source,
        ?PaymentAccount $account = null,
    ): Payment {
        $player = Player::withoutBranchScope()->findOrFail($booking->player_id);

        return DB::transaction(function () use ($booking, $player, $method, $source, $account): Payment {
            $this->assertAccountMatchesBranch($account, $booking->branch_id);

            $payment = $this->recordPayment->execute(
                purpose: PaymentPurpose::PrivatePackage,
                amount: (string) $booking->amount,
                method: $method,
                source: $source,
                player: $player,
                account: $account,
            );

            $booking->forceFill(['payment_id' => $payment->id])->save();

            return $payment;
        });
    }

    private function assertAccountMatchesBranch(?PaymentAccount $account, int $branchId): void
    {
        if ($account !== null && $account->branch_id !== null && $account->branch_id !== $branchId) {
            throw new DomainException(__('billing::messages.errors.invalid_payment_account'));
        }
    }
}
