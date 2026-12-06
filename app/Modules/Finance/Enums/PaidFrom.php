<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

enum PaidFrom: string
{
    case Cashbox = 'cashbox';
    case Account = 'account';
}
