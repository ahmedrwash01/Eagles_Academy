<?php

declare(strict_types=1);

namespace App\Modules\Players\Support;

use App\Modules\Players\Enums\KitItem;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class KitAvailabilityRule
{
    private const JACKET_LEAD_DAYS = 14;

    public static function availableFromFor(KitItem $item, ?CarbonInterface $activatedAt = null): ?CarbonImmutable
    {
        if ($item !== KitItem::Jacket) {
            return null;
        }

        $base = $activatedAt !== null ? CarbonImmutable::instance($activatedAt) : CarbonImmutable::today();

        return $base->addDays(self::JACKET_LEAD_DAYS);
    }
}
