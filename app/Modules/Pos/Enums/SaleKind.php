<?php

declare(strict_types=1);

namespace App\Modules\Pos\Enums;

enum SaleKind: string
{
    case SubscriptionPlan = 'subscription_plan';
    case SubscriptionDue = 'subscription_due';
    case PendingPayment = 'pending_payment';
    case PrivatePackage = 'private_package';
    case Merchandise = 'merchandise';
    case Trip = 'trip';
}
