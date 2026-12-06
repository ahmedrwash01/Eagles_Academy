<?php

declare(strict_types=1);

namespace App\Modules\Pos\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Pos\Enums\InvoiceStatus;
use App\Modules\Pos\Events\PosInvoiceReturned;
use App\Modules\Pos\Exceptions\NoOpenShift;
use App\Modules\Pos\Exceptions\ReturnNotAllowed;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Pos\Models\PosShift;
use App\Modules\Pos\Services\CatalogRegistry;
use App\Modules\Pos\Services\ReturnApprover;
use Illuminate\Support\Facades\DB;

final readonly class ReturnInvoice
{
    public function __construct(
        private CatalogRegistry $catalog,
        private ReturnApprover $approver,
    ) {}

    public function execute(
        PosInvoice $invoice,
        User $actor,
        string $reason,
        ?string $managerUsername = null,
        ?string $managerPassword = null,
    ): PosInvoice {
        if ($invoice->status !== InvoiceStatus::Paid) {
            throw new ReturnNotAllowed(__('pos::messages.errors.only_paid_returnable'));
        }

        $invoice->loadMissing('lines');
        foreach ($invoice->lines as $line) {
            if (! $this->catalog->handler($line->kind)->isReturnable()) {
                throw new ReturnNotAllowed(__('pos::messages.errors.line_not_returnable'));
            }
        }

        $shift = PosShift::query()->where('cashier_id', $actor->id)->whereNull('closed_at')->first();
        if ($shift === null) {
            throw NoOpenShift::create();
        }

        $approvedBy = $actor->is_owner
            ? $actor
            : $this->approver->verify((string) $managerUsername, (string) $managerPassword, $actor->id);

        $returned = DB::transaction(function () use ($invoice, $actor, $approvedBy, $reason, $shift): PosInvoice {
            foreach ($invoice->lines as $line) {
                $this->catalog->handler($line->kind)->reverse($line);
                if ($line->payment_id !== null) {
                    Payment::withoutBranchScope()->whereKey($line->payment_id)->update([
                        'status' => PaymentStatus::Refunded->value,
                        'refunded_at' => now(),
                        'refunded_by' => $actor->id,
                    ]);
                }
            }

            $invoice->forceFill([
                'status' => InvoiceStatus::Returned,
                'returned_at' => now(),
                'returned_by' => $actor->id,
                'return_approved_by' => $approvedBy->id,
                'return_reason' => trim($reason),
                'return_shift_id' => $shift->id,
            ])->save();

            return $invoice->refresh();
        });

        PosInvoiceReturned::dispatch($returned->id, $returned->branch_id, $shift->id, (string) $returned->total);

        return $returned;
    }
}
