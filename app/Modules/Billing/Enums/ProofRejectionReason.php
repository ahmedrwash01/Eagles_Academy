<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum ProofRejectionReason: string
{
    case Unreadable = 'unreadable';
    case AmountMismatch = 'amount_mismatch';
    case WrongAccount = 'wrong_account';
    case Duplicate = 'duplicate';
    case Other = 'other';

    public function labelKey(): string
    {
        return "billing::messages.rejection_reasons.{$this->value}";
    }
}
