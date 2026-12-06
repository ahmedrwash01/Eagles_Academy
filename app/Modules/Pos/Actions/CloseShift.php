<?php

declare(strict_types=1);

namespace App\Modules\Pos\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Services\CashboxLedger;
use App\Modules\Pos\Enums\InvoiceStatus;
use App\Modules\Pos\Events\PosShiftClosed;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Pos\Models\PosShift;
use App\Modules\Pos\Queries\ShiftTotals;
use Illuminate\Support\Facades\DB;

final readonly class CloseShift
{
    public function __construct(
        private ShiftTotals $totals,
        private CashboxLedger $cashbox,
    ) {}

    public function execute(PosShift $shift, User $closedBy, string $countedCash, ?string $note = null): PosShift
    {
        if (! $shift->isOpen()) {
            throw new SaleNotAllowed(__('pos::messages.errors.shift_already_closed'));
        }

        $hasHeld = PosInvoice::query()
            ->where('shift_id', $shift->id)
            ->where('status', InvoiceStatus::Held)
            ->exists();

        if ($hasHeld) {
            throw new SaleNotAllowed(__('pos::messages.errors.held_invoices_block_close'));
        }

        $summary = $this->totals->forShift($shift);
        $expected = $summary['expectedCash'];
        $counted = number_format(max(0, (float) $countedCash), 2, '.', '');
        $diffCents = ((int) round(((float) $counted) * 100)) - ((int) round(((float) $expected) * 100));
        $difference = number_format($diffCents / 100, 2, '.', '');

        if ($diffCents !== 0 && trim((string) $note) === '') {
            throw new SaleNotAllowed(__('pos::messages.errors.close_note_required'));
        }

        $closed = DB::transaction(function () use ($shift, $closedBy, $expected, $counted, $difference, $note): PosShift {
            $shift->forceFill([
                'closed_at' => now(),
                'closed_by' => $closedBy->id,
                'expected_cash' => $expected,
                'counted_cash' => $counted,
                'difference' => $difference,
                'close_note' => $note !== null ? trim($note) : null,
            ])->save();

            if ((float) $counted > 0) {
                $this->cashbox->record(
                    kind: CashboxEntryKind::ShiftClose,
                    amount: $counted,
                    reference: $shift,
                    note: $note,
                    createdByUserId: $closedBy->id,
                    occurredAt: $shift->closed_at,
                    branchId: $shift->branch_id,
                );
            }

            return $shift->refresh();
        });

        PosShiftClosed::dispatch($closed->id, $closed->branch_id, $expected, $counted, $difference);

        return $closed;
    }
}
