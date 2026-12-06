<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum PaymentAccountType: string
{
    case Instapay = 'instapay';
    case Wallet = 'wallet';
    case BankTransfer = 'bank_transfer';

    public function labelKey(): string
    {
        return "billing::messages.account_types.{$this->value}";
    }
}
