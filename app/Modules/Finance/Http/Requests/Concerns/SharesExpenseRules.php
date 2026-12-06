<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests\Concerns;

use App\Modules\Finance\DTOs\ExpenseData;
use App\Modules\Finance\Enums\PaidFrom;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

trait SharesExpenseRules
{
    /**
     * @return array<string, mixed>
     */
    protected function expenseRules(): array
    {
        return [
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'spent_on' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:255'],
            'paid_from' => ['required', Rule::enum(PaidFrom::class)],
            'payment_account_id' => ['nullable', 'integer', 'required_if:paid_from,'.PaidFrom::Account->value, 'exists:payment_accounts,id'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'remove_receipt' => ['nullable', 'boolean'],
        ];
    }

    public function toExpenseData(): ExpenseData
    {
        $validated = $this->validated();

        return new ExpenseData(
            categoryId: (int) $validated['expense_category_id'],
            amount: (string) $validated['amount'],
            spentOn: CarbonImmutable::parse((string) $validated['spent_on']),
            description: (string) $validated['description'],
            paidFrom: PaidFrom::from((string) $validated['paid_from']),
            paymentAccountId: isset($validated['payment_account_id']) ? (int) $validated['payment_account_id'] : null,
            receipt: $this->file('receipt'),
            removeReceipt: $this->boolean('remove_receipt'),
        );
    }
}
