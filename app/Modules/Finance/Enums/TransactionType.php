<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum TransactionType: string
{
    case Revenue = 'revenue';
    case Expense = 'expense';

    public function labelKey(): string
    {
        return "finance::messages.types.{$this->value}";
    }
}
