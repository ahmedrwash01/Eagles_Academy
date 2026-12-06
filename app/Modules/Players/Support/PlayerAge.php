<?php

declare(strict_types=1);

namespace App\Modules\Players\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class PlayerAge
{
    public static function years(CarbonInterface $birthDate, ?CarbonInterface $today = null): int
    {
        $reference = $today !== null ? CarbonImmutable::instance($today)->startOfDay() : CarbonImmutable::today();

        return max(0, (int) CarbonImmutable::instance($birthDate)->startOfDay()->diffInYears($reference));
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function birthDateRangeForAge(int $age, ?CarbonInterface $today = null): array
    {
        $reference = $today !== null ? CarbonImmutable::instance($today)->startOfDay() : CarbonImmutable::today();

        $from = $reference->subYears($age + 1)->addDay()->toDateString();
        $to = $reference->subYears($age)->toDateString();

        return [$from, $to];
    }

    public static function label(int $years): string
    {
        return trans_choice('players::messages.age_choice', $years, ['count' => $years]);
    }
}
