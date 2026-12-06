<?php

declare(strict_types=1);

namespace App\Modules\Pos\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Access\Models\User;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Services\CashboxLedger;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Models\PosShift;
use Illuminate\Support\Facades\DB;

final readonly class OpenShift
{
    public function __construct(
        private CurrentBranch $currentBranch,
        private CashboxLedger $cashbox,
    ) {}

    public function execute(User $cashier, string $openingBalance): PosShift
    {
        $balance = number_format(max(0, (float) $openingBalance), 2, '.', '');
        $branchId = $this->currentBranch->id();

        return DB::transaction(function () use ($cashier, $balance, $branchId): PosShift {
            $exists = PosShift::withoutBranchScope()
                ->where('cashier_id', $cashier->id)
                ->whereNull('closed_at')
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw new SaleNotAllowed(__('pos::messages.errors.shift_already_open'));
            }

            $shift = PosShift::withoutBranchScope()->create([
                'branch_id' => $branchId,
                'cashier_id' => $cashier->id,
                'opened_at' => now(),
                'opening_balance' => $balance,
            ]);

            if ((float) $balance > 0) {
                $this->cashbox->record(
                    kind: CashboxEntryKind::ShiftOpen,
                    amount: '-'.$balance,
                    reference: $shift,
                    note: $cashier->name,
                    createdByUserId: $cashier->id,
                    occurredAt: $shift->opened_at,
                    branchId: $branchId,
                );
            }

            return $shift;
        });
    }
}
