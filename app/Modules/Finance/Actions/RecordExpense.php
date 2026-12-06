<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Finance\DTOs\ExpenseData;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Enums\PaidFrom;
use App\Modules\Finance\Exceptions\InsufficientCashbox;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Services\CashboxLedger;
use App\Modules\Finance\Services\ExpenseReceiptStorage;
use InvalidArgumentException;

final readonly class RecordExpense
{
    public function __construct(
        private CurrentBranch $currentBranch,
        private CashboxLedger $cashbox,
        private ExpenseReceiptStorage $receipts,
    ) {}

    public function execute(ExpenseData $data, int $userId): Expense
    {
        $category = ExpenseCategory::query()->findOrFail($data->categoryId);
        if ($category->archived_at !== null) {
            throw new InvalidArgumentException(__('finance::messages.errors.archived_category'));
        }
        if ($data->spentOn->startOfDay()->gt(now()->endOfDay())) {
            throw new InvalidArgumentException(__('finance::messages.errors.future_date'));
        }
        if ((float) $data->amount <= 0) {
            throw new InvalidArgumentException(__('finance::messages.errors.positive_amount'));
        }

        $branchId = $this->currentBranch->id() ?? 1;
        $amount = number_format((float) $data->amount, 2, '.', '');
        $receiptPath = $data->receipt !== null ? $this->receipts->store($data->receipt) : null;

        return $this->cashbox->withinBranchLock($branchId, function (string $balance) use ($branchId, $data, $amount, $receiptPath, $userId): Expense {
            if ($data->paidFrom === PaidFrom::Cashbox && ((float) $balance) < ((float) $amount)) {
                $this->receipts->delete($receiptPath);
                throw InsufficientCashbox::forAmount($balance);
            }

            $expense = Expense::query()->create([
                'branch_id' => $branchId,
                'expense_category_id' => $data->categoryId,
                'amount' => $amount,
                'spent_on' => $data->spentOn->toDateString(),
                'description' => trim($data->description),
                'paid_from' => $data->paidFrom,
                'payment_account_id' => $data->paidFrom === PaidFrom::Account ? $data->paymentAccountId : null,
                'receipt_path' => $receiptPath,
                'recorded_by' => $userId,
            ]);

            if ($data->paidFrom === PaidFrom::Cashbox) {
                $this->cashbox->record(
                    kind: CashboxEntryKind::Expense,
                    amount: '-'.$amount,
                    reference: $expense,
                    note: $expense->description,
                    createdByUserId: $userId,
                    occurredAt: now(),
                    branchId: $branchId,
                );
            }

            return $expense;
        });
    }
}
