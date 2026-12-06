<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

use App\Modules\Billing\Enums\PaymentPurpose;

enum RevenueSource: string
{
    case Subscriptions = 'subscriptions';
    case Private = 'private';
    case Trips = 'trips';
    case Merchandise = 'merchandise';
    case Banners = 'banners';

    /**
     * @return list<PaymentPurpose>
     */
    public function purposes(): array
    {
        return match ($this) {
            self::Subscriptions => [PaymentPurpose::Registration, PaymentPurpose::Subscription],
            self::Private => [PaymentPurpose::PrivatePackage],
            self::Trips => [PaymentPurpose::Trip],
            self::Merchandise => [PaymentPurpose::Merchandise],
            self::Banners => [PaymentPurpose::Banner],
        };
    }

    public function labelKey(): string
    {
        return "finance::messages.sources.{$this->value}";
    }
}
