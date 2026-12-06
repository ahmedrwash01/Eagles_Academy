<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class Season
{
    public static function start(?CarbonInterface $date = null): CarbonImmutable
    {
        $rawMonth = app(SettingsRepository::class)->int(SettingKey::SeasonStartMonth);
        $startMonth = ($rawMonth >= 1 && $rawMonth <= 12) ? $rawMonth : 9;

        $ref = $date !== null
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::now();

        $year = $ref->month >= $startMonth ? $ref->year : $ref->year - 1;

        return CarbonImmutable::create($year, $startMonth, 1, 0, 0, 0) ?: $ref->startOfYear();
    }

    public static function end(?CarbonInterface $date = null): CarbonImmutable
    {
        return self::start($date)->addYear()->subDay()->endOfDay();
    }
}
