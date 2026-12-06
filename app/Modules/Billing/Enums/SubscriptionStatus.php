<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum SubscriptionStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Frozen = 'frozen';
    case Cancelled = 'cancelled';
}
