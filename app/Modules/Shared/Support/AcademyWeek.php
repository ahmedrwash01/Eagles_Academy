<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final readonly class AcademyWeek
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public int $weekStartsOn,
    ) {}

    public static function forDate(?CarbonInterface $date = null): self
    {
        $raw = app(SettingsRepository::class)->int(SettingKey::WeekStartsOn);
        $weekStartsOn = ($raw >= 0 && $raw <= 6) ? $raw : CarbonInterface::SATURDAY;

        $reference = $date !== null
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::now();

        $start = $reference->startOfWeek($weekStartsOn)->startOfDay();
        $end = $start->addDays(6)->endOfDay();

        return new self($start, $end, $weekStartsOn);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function bounds(?CarbonInterface $date = null): array
    {
        $week = self::forDate($date);

        return [$week->start, $week->end];
    }

    public function contains(CarbonInterface $date): bool
    {
        $instant = CarbonImmutable::instance($date);

        return $instant->betweenIncluded($this->start, $this->end);
    }
}
