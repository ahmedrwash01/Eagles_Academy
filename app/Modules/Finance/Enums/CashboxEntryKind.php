<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum CashboxEntryKind: string
{
    case ShiftOpen = 'shift_open';
    case ShiftClose = 'shift_close';
    case CashPayment = 'cash_payment';
    case CashRefund = 'cash_refund';
    case Expense = 'expense';
    case ExpenseReversal = 'expense_reversal';
    case Adjustment = 'adjustment';
}
