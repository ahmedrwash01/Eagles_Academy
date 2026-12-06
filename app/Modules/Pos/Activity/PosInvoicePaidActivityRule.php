<?php

declare(strict_types=1);

namespace App\Modules\Pos\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Pos\Events\PosInvoicePaid;
use App\Modules\Pos\Models\PosInvoice;

final class PosInvoicePaidActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return PosInvoicePaid::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof PosInvoicePaid) {
            return null;
        }

        $invoice = PosInvoice::query()->find($event->invoiceId);

        return new ActivityDraft(
            action: 'pos.invoice_paid',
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
