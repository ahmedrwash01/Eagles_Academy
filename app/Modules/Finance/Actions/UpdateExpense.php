<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\DTOs\ExpenseData;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Enums\PaidFrom;
use App\Modules\Finance\Exceptions\InsufficientCashbox;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Services\CashboxLedger;
use App\Modules\Finance\Services\ExpenseReceiptStorage;
use InvalidArgumentException;

final readonly class UpdateExpense
{
    public function __construct(
        private CashboxLedger $cashbox,
        private ExpenseReceiptStorage $receipts,
    ) {}

    public function execute(Expense $expense, ExpenseData $data, int $userId): Expense
    {
        $category = ExpenseCategory::query()->findOrFail($data->categoryId);
        if ($category->archived_at !== null && $category->id !== $expense->expense_category_id) {
            throw new InvalidArgumentException(__('finance::messages.errors.archived_category'));
        }
        if ($data->spentOn->startOfDay()->gt(now()->endOfDay())) {
            throw new InvalidArgumentException(__('finance::messages.errors.future_date'));
        }

        $oldPaidFrom = $expense->paid_from;
        $oldAmount = (string) $expense->amount;
        $oldReceipt = $expense->receipt_path;
        $newAmount = number_format((float) $data->amount, 2, '.', '');
        $newReceipt = $data->receipt !== null ? $this->receipts->store($data->receipt) : ($data->removeReceipt ? null : $oldReceipt);

        $updated = $this->cashbox->withinBranchLock($expense->branch_id, function (string $balance) use ($expense, $data, $oldPaidFrom, $oldAmount, $newAmount, $newReceipt, $userId): Expense {
            $projected = ((float) $balance) + ($oldPaidFrom === PaidFrom::Cashbox ? (float) $oldAmount : 0.0);
            if ($data->paidFrom === PaidFrom::Cashbox && $projected < (float) $newAmount) {
                throw InsufficientCashbox::forAmount(number_format($projected, 2, '.', ''));
            }

            if ($oldPaidFrom === PaidFrom::Cashbox) {
                $this->cashbox->record(CashboxEntryKind::ExpenseReversal, $oldAmount, $expense, $expense->description, $userId, now(), $expense->branch_id);
            }

            $expense->forceFill([
                'expense_category_id' => $data->categoryId,
                'amount' => $newAmount,
                'spent_on' => $data->spentOn->toDateString(),
                'description' => trim($data->description),
                'paid_from' => $data->paidFrom,
                'payment_account_id' => $data->paidFrom === PaidFrom::Account ? $data->paymentAccountId : null,
                'receipt_path' => $newReceipt,
                'updated_by' => $userId,
            ])->save();

            if ($data->paidFrom === PaidFrom::Cashbox) {
                $this->cashbox->record(CashboxEntryKind::Expense, '-'.$newAmount, $expense, $expense->description, $userId, now(), $expense->branch_id);
            }

            return $expense->refresh();
        });

        if ($oldReceipt !== null && $oldReceipt !== $newReceipt) {
            $this->receipts->delete($oldReceipt);
        }

        return $updated;
    }
}
