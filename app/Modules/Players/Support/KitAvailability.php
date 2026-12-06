<?php

declare(strict_types=1);

namespace App\Modules\Players\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class KitAvailability
{
    public const JACKET_LEAD_DAYS = 14;

    public static function jacketAvailableFrom(?CarbonInterface $from = null): CarbonImmutable
    {
        $base = $from !== null ? CarbonImmutable::instance($from) : CarbonImmutable::today();

        return $base->addDays(self::JACKET_LEAD_DAYS)->startOfDay();
    }
}
