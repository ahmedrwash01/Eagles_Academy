<?php

declare(strict_types=1);

namespace App\Modules\Pos\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Pos\Events\PosInvoiceReturned;
use App\Modules\Pos\Models\PosInvoice;

final class PosInvoiceReturnedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return PosInvoiceReturned::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof PosInvoiceReturned) {
            return null;
        }

        $invoice = PosInvoice::query()->find($event->invoiceId);

        return new ActivityDraft(
            action: 'pos.invoice_returned',
            subjectType: 'pos_invoice',
            subjectId: $event->invoiceId,
            params: [
                'number' => $invoice->number ?? ('#'.$event->invoiceId),
                'total' => $event->total,
            ],
            linkRoute: 'pos.index',
        );
    }
}
