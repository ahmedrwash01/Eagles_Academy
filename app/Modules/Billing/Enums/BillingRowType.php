<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum BillingRowType: string
{
    case Payment = 'payment';
    case Subscription = 'subscription';
    case Freeze = 'freeze';
}
