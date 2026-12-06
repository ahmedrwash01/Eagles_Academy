<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Support;

use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class RatingPeriod
{
    public static function parse(?string $raw = null): CarbonImmutable
    {
        if ($raw !== null && preg_match('/^\d{4}-\d{2}/', trim($raw))) {
            try {
                return CarbonImmutable::parse(substr(trim($raw), 0, 7).'-01')->startOfMonth();
            } catch (\Throwable) {
            }
        }

        return CarbonImmutable::now()->startOfMonth();
    }

    public static function deadline(CarbonInterface $period): CarbonImmutable
    {
        $month = CarbonImmutable::instance($period)->startOfMonth();
        $rawDay = app(SettingsRepository::class)->int(SettingKey::RatingDeadlineDay);
        $day = max(1, min($rawDay, $month->daysInMonth));

        return $month->day($day)->startOfDay();
    }

    public static function isOverdue(CarbonInterface $period, ?CarbonInterface $now = null): bool
    {
        $ref = CarbonImmutable::instance($now ?? now());

        return $ref->gt(self::deadline($period)->endOfDay());
    }
}
