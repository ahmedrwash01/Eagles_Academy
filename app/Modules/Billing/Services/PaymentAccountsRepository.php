<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\PaymentAccount;

final readonly class PaymentAccountsRepository
{
    public function __construct(
        private BillingRulesProvider $rulesProvider,
    ) {}

    /** @return array<string, mixed> */
    public function activeForApp(?int $branchId = null): array
    {
        $rules = $this->rulesProvider->get();

        $accounts = PaymentAccount::query()
            ->where('is_active', true)
            ->where('show_in_app', true)
            ->forBranch($branchId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (PaymentAccount $account): array => [
                'id' => $account->id,
                'branch_id' => $account->branch_id,
                'type' => $account->type->value,
                'type_label' => __($account->type->labelKey()),
                'provider_label' => $account->provider_label,
                'account_name' => $account->account_name,
                'account_identifier' => $account->account_identifier,
                'extra' => $account->extra,
                'instructions_ar' => $account->instructions_ar,
                'instructions_en' => $account->instructions_en,
                'qr_url' => $account->qrUrl(),
            ])
            ->all();

        return [
            'accounts' => $accounts,
            'accept_cash_at_academy' => $rules->acceptCashAtAcademy,
            'proof_rules' => [
                'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
                'max_size_kb' => 5120,
                'window_hours' => $rules->proofWindowHours,
                'max_attempts' => $rules->proofMaxAttempts,
            ],
        ];
    }
}
