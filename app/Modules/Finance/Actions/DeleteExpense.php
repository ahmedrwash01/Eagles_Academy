<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Enums\PaidFrom;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Services\CashboxLedger;

final readonly class DeleteExpense
{
    public function __construct(private CashboxLedger $cashbox) {}

    public function execute(Expense $expense, int $userId): void
    {
        $this->cashbox->withinBranchLock($expense->branch_id, function () use ($expense, $userId): void {
            if ($expense->paid_from === PaidFrom::Cashbox) {
                $this->cashbox->record(
                    kind: CashboxEntryKind::ExpenseReversal,
                    amount: (string) $expense->amount,
                    reference: $expense,
                    note: $expense->description,
                    createdByUserId: $userId,
                    occurredAt: now(),
                    branchId: $expense->branch_id,
                );
            }

            $expense->forceFill(['deleted_by' => $userId])->save();
            $expense->delete();
        });
    }
}
