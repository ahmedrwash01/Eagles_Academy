<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum SubscriptionDisplay: string
{
    case Paid = 'paid';
    case Late = 'late';
    case NotPaid = 'not_paid';
    case CashPending = 'cash_pending';
    case Frozen = 'frozen';
    case None = 'none';

    public function labelKey(): string
    {
        return "billing::messages.display.{$this->value}";
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Paid => 'success',
            self::Late => 'red',
            self::NotPaid => 'soft-red',
            self::CashPending => 'warning',
            self::Frozen, self::None => 'neutral',
        };
    }
}
