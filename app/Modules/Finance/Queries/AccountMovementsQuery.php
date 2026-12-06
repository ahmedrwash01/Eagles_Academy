<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Finance\DTOs\FinanceRange;
use App\Modules\Finance\Enums\PaidFrom;
use App\Modules\Finance\Models\Expense;

final readonly class AccountMovementsQuery
{
    public function __construct(
        private CurrentBranch $currentBranch,
    ) {}

    /** @return list<array{label: string, type: string, revenue_in: float, expenses_out: float, net: float}> */
    public function forRange(FinanceRange $range): array
    {
        $branchId = $this->currentBranch->id();

        $cashIn = (float) Payment::query()
            ->where('status', PaymentStatus::Confirmed)
            ->where('method', PaymentMethod::Cash)
            ->whereBetween('paid_at', [$range->start, $range->end])
            ->sum('amount');

        $cashOut = (float) Expense::query()
            ->where('paid_from', PaidFrom::Cashbox)
            ->whereBetween('spent_on', [$range->start->toDateString(), $range->end->toDateString()])
            ->sum('amount');

        $rows = [[
            'label' => __('finance::messages.paid_from.cashbox'),
            'type' => 'cashbox',
            'revenue_in' => $cashIn,
            'expenses_out' => $cashOut,
            'net' => $cashIn - $cashOut,
        ]];

        $accounts = PaymentAccount::query()
            ->forBranch($branchId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $paymentsByAccount = Payment::query()
            ->where('status', PaymentStatus::Confirmed)
            ->whereNotNull('payment_account_id')
            ->whereBetween('paid_at', [$range->start, $range->end])
            ->selectRaw('payment_account_id, SUM(amount) as total')
            ->groupBy('payment_account_id')
            ->pluck('total', 'payment_account_id');

        $expensesByAccount = Expense::query()
            ->where('paid_from', PaidFrom::Account)
            ->whereNotNull('payment_account_id')
            ->whereBetween('spent_on', [$range->start->toDateString(), $range->end->toDateString()])
            ->selectRaw('payment_account_id, SUM(amount) as total')
            ->groupBy('payment_account_id')
            ->pluck('total', 'payment_account_id');

        foreach ($accounts as $account) {
            $in = (float) ($paymentsByAccount[$account->id] ?? 0);
            $out = (float) ($expensesByAccount[$account->id] ?? 0);
            $rows[] = [
                'label' => $account->provider_label.' — '.$account->account_name,
                'type' => $account->type->value,
                'revenue_in' => $in,
                'expenses_out' => $out,
                'net' => $in - $out,
            ];
        }

        return $rows;
    }
}
