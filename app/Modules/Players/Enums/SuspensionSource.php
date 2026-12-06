<?php

declare(strict_types=1);

namespace App\Modules\Players\Enums;

enum SuspensionSource: string
{
    case Manual = 'manual';
    case Billing = 'billing';
}
