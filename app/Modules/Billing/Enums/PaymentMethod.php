<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Instapay = 'instapay';
    case Wallet = 'wallet';
    case BankTransfer = 'bank_transfer';

    public function requiresAccount(): bool
    {
        return match ($this) {
            self::Instapay, self::Wallet, self::BankTransfer => true,
            self::Cash, self::Card => false,
        };
    }

    public function labelKey(): string
    {
        return "billing::messages.methods.{$this->value}";
    }
}
