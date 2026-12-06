<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\BillingRulesProvider;
use App\Modules\Players\Models\Player;
use Carbon\CarbonInterface;
use DomainException;

final readonly class RecordPayment
{
    public function __construct(
        private CurrentBranch $currentBranch,
        private BillingRulesProvider $rulesProvider,
    ) {}

    public function execute(
        PaymentPurpose $purpose,
        string $amount,
        PaymentMethod $method,
        PaymentSource $source,
        ?Player $player = null,
        ?SubscriptionPlan $plan = null,
        ?PaymentAccount $account = null,
        ?CarbonInterface $expiresAt = null,
        ?string $description = null,
    ): Payment {
        $rules = $this->rulesProvider->get();

        if ($source === PaymentSource::App && $method === PaymentMethod::Cash && ! $rules->acceptCashAtAcademy) {
            throw new DomainException(__('billing::messages.errors.cash_disabled_in_app'));
        }

        if ($source === PaymentSource::App && $method === PaymentMethod::Card) {
            throw new DomainException(__('billing::messages.errors.card_pos_only'));
        }

        if ($method->requiresAccount()) {
            if ($source === PaymentSource::App && $account === null) {
                throw new DomainException(__('billing::messages.errors.invalid_payment_account'));
            }
            if ($account !== null && (! $account->is_active || $account->type->value !== $method->value)) {
                throw new DomainException(__('billing::messages.errors.invalid_payment_account'));
            }
            if ($source === PaymentSource::App && ! $account->show_in_app) {
                throw new DomainException(__('billing::messages.errors.account_not_in_app'));
            }
        }

        $status = $method->requiresAccount() ? PaymentStatus::AwaitingProof : PaymentStatus::Pending;
        $accountId = $method->requiresAccount() && $account !== null ? $account->id : null;

        return Payment::withoutBranchScope()->create([
            'branch_id' => $player !== null ? $player->branch_id : $this->currentBranch->id(),
            'player_id' => $player?->id,
            'plan_id' => $plan?->id,
            'payment_account_id' => $accountId,
            'purpose' => $purpose,
            'description' => $description,
            'amount' => $amount,
            'method' => $method,
            'status' => $status,
            'source' => $source,
            'expires_at' => $expiresAt ?? ($method->requiresAccount() ? now()->addHours($rules->proofWindowHours) : null),
        ]);
    }
}
