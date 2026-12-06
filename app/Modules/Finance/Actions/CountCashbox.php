<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Models\CashboxCount;
use App\Modules\Finance\Services\CashboxLedger;
use InvalidArgumentException;

final readonly class CountCashbox
{
    public function __construct(
        private CurrentBranch $currentBranch,
        private CashboxLedger $cashbox,
    ) {}

    public function execute(string $countedAmount, ?string $note, int $userId): CashboxCount
    {
        $branchId = $this->currentBranch->id() ?? 1;
        $counted = number_format(max(0, (float) $countedAmount), 2, '.', '');

        return $this->cashbox->withinBranchLock($branchId, function (string $expected) use ($branchId, $counted, $note, $userId): CashboxCount {
            $diffCents = ((int) round(((float) $counted) * 100)) - ((int) round(((float) $expected) * 100));
            $difference = number_format($diffCents / 100, 2, '.', '');

            if ($diffCents !== 0 && trim((string) $note) === '') {
                throw new InvalidArgumentException(__('finance::messages.errors.count_note_required'));
            }

            $count = CashboxCount::query()->create([
                'branch_id' => $branchId,
                'counted_amount' => $counted,
                'expected_balance' => $expected,
                'difference' => $difference,
                'note' => $note !== null ? trim($note) : null,
                'counted_by' => $userId,
                'counted_at' => now(),
            ]);

            if ($diffCents !== 0) {
                $this->cashbox->record(
                    kind: CashboxEntryKind::Adjustment,
                    amount: $difference,
                    reference: $count,
                    note: $count->note,
                    createdByUserId: $userId,
                    occurredAt: $count->counted_at,
                    branchId: $branchId,
                );
            }

            return $count;
        });
    }
}
