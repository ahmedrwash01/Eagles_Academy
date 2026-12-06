<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum PaymentSource: string
{
    case App = 'app';
    case Pos = 'pos';
    case Manual = 'manual';
}
