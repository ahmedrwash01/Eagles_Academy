<?php

declare(strict_types=1);

namespace App\Modules\Finance\Exceptions;

use DomainException;

final class InsufficientCashbox extends DomainException
{
    public static function forAmount(string $balance): self
    {
        return new self(__('finance::messages.errors.insufficient_cashbox', [
            'balance' => number_format((float) $balance, 2),
        ]));
    }
}
