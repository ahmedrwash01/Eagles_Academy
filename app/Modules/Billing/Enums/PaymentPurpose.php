<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum PaymentPurpose: string
{
    case Registration = 'registration';
    case Subscription = 'subscription';
    case PrivatePackage = 'private_package';
    case Trip = 'trip';
    case Merchandise = 'merchandise';
    case Banner = 'banner';

    public function labelKey(): string
    {
        return "billing::messages.purposes.{$this->value}";
    }
}
