<?php

declare(strict_types=1);

namespace App\Modules\Finance\DTOs;

use App\Modules\Shared\Support\Locale;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Throwable;

final readonly class FinanceRange
{
    /**
     * @param  array<string, string>  $prevParams
     * @param  array<string, string>  $nextParams
     */
    public function __construct(
        public string $range,
        public string $label,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public CarbonImmutable $prevStart,
        public CarbonImmutable $prevEnd,
        public string $comparisonLabel,
        public array $prevParams,
        public array $nextParams,
        public bool $canGoNext,
    ) {}

    public static function fromInput(
        ?string $range = null,
        ?string $month = null,
        ?string $year = null,
        ?CarbonInterface $today = null,
    ): self {
        $now = $today !== null ? CarbonImmutable::instance($today) : CarbonImmutable::now();
        $mode = $range === 'year' ? 'year' : 'month';
        $locale = Locale::current();

        if ($mode === 'year') {
            $parsedYear = ($year !== null && preg_match('/^\d{4}$/', $year) === 1) ? (int) $year : $now->year;
            if ($parsedYear < 2000 || $parsedYear > $now->year) {
                $parsedYear = $now->year;
            }

            $start = CarbonImmutable::create($parsedYear, 1, 1)->startOfDay();
            $isCurrent = $parsedYear === $now->year;
            $end = $isCurrent ? $now->endOfDay() : $start->endOfYear();
            $prevStart = $start->subYear();
            $prevEnd = $isCurrent
                ? $prevStart->setMonth($now->month)->setDay(min($now->day, $prevStart->setMonth($now->month)->daysInMonth))->endOfDay()
                : $prevStart->endOfYear();

            return new self(
                range: 'year',
                label: (string) $parsedYear,
                start: $start,
                end: $end,
                prevStart: $prevStart,
                prevEnd: $prevEnd,
                comparisonLabel: (string) ($parsedYear - 1),
                prevParams: ['range' => 'year', 'year' => (string) ($parsedYear - 1)],
                nextParams: ['range' => 'year', 'year' => (string) min($now->year, $parsedYear + 1)],
                canGoNext: ! $isCurrent,
            );
        }

        $target = $now->startOfMonth();
        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month) === 1) {
            try {
                $candidate = CarbonImmutable::createFromFormat('Y-m', $month)->startOfMonth();
                if ($candidate->lte($now->startOfMonth()) && $candidate->year >= 2000) {
                    $target = $candidate;
                }
            } catch (Throwable) {
            }
        }

        $isCurrent = $target->format('Y-m') === $now->format('Y-m');
        $end = $isCurrent ? $now->endOfDay() : $target->endOfMonth();
        $prevStart = $target->subMonthNoOverflow()->startOfMonth();
        $prevEnd = $isCurrent
            ? $prevStart->setDay(min($now->day, $prevStart->daysInMonth))->endOfDay()
            : $prevStart->endOfMonth();

        return new self(
            range: 'month',
            label: $target->locale($locale)->translatedFormat('F Y'),
            start: $target,
            end: $end,
            prevStart: $prevStart,
            prevEnd: $prevEnd,
            comparisonLabel: $prevStart->locale($locale)->translatedFormat('F'),
            prevParams: ['range' => 'month', 'month' => $prevStart->format('Y-m')],
            nextParams: ['range' => 'month', 'month' => $target->addMonthNoOverflow()->format('Y-m')],
            canGoNext: ! $isCurrent,
        );
    }

    /**
     * @return array<string, string>
     */
    public function queryParams(): array
    {
        return $this->range === 'year'
            ? ['range' => 'year', 'year' => (string) $this->start->year]
            : ['range' => 'month', 'month' => $this->start->format('Y-m')];
    }
}
