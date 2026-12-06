<?php

declare(strict_types=1);

namespace App\Modules\Pos\Actions;

use App\Modules\Pos\Enums\InvoiceStatus;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Models\PosInvoice;

final class CancelHeldInvoice
{
    public function execute(PosInvoice $invoice): PosInvoice
    {
        if ($invoice->status !== InvoiceStatus::Held) {
            throw new SaleNotAllowed(__('pos::messages.errors.only_held_cancellable'));
        }

        $invoice->forceFill(['status' => InvoiceStatus::Cancelled])->save();

        return $invoice->refresh();
    }
}
