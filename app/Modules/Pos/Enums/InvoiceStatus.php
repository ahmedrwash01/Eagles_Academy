<?php

declare(strict_types=1);

namespace App\Modules\Pos\Enums;

enum InvoiceStatus: string
{
    case Held = 'held';
    case Paid = 'paid';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function labelKey(): string
    {
        return "pos::messages.statuses.{$this->value}";
    }
}
