<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final readonly class BillingCalendar
{
    public function __construct(private BillingRulesProvider $rules) {}

    /**
     * @return array{period_start: CarbonImmutable, period_end: CarbonImmutable, due_on: CarbonImmutable}
     */
    public function firstPeriod(CarbonInterface $startsOn, SubscriptionPlan $plan): array
    {
        $start = CarbonImmutable::instance($startsOn)->startOfDay();
        $rules = $this->rules->get();
        $months = max(1, $plan->duration_months);

        if ($rules->dueMode === 'registration_date') {
            return [
                'period_start' => $start,
                'period_end' => $start->addMonthsNoOverflow($months)->subDay(),
                'due_on' => $start,
            ];
        }

        $nextDueBase = $start->day < $rules->dueDay
            ? $this->clippedDueDate($start, $rules->dueDay)
            : $this->clippedDueDate($start->addMonthNoOverflow(), $rules->dueDay);

        $endDue = $this->clippedDueDate($nextDueBase->addMonthsNoOverflow($months - 1), $rules->dueDay);

        return [
            'period_start' => $start,
            'period_end' => $endDue->subDay(),
            'due_on' => $start,
        ];
    }

    /**
     * @return array{period_start: CarbonImmutable, period_end: CarbonImmutable, due_on: CarbonImmutable}
     */
    public function nextPeriod(Subscription $previous, SubscriptionPlan $plan): array
    {
        $start = CarbonImmutable::instance($previous->period_end)->startOfDay()->addDay();
        $rules = $this->rules->get();
        $months = max(1, $plan->duration_months);

        if ($rules->dueMode === 'registration_date') {
            return [
                'period_start' => $start,
                'period_end' => $start->addMonthsNoOverflow($months)->subDay(),
                'due_on' => $start,
            ];
        }

        $dueOn = $this->clippedDueDate($start, $rules->dueDay);
        $endDue = $this->clippedDueDate($start->addMonthsNoOverflow($months), $rules->dueDay);

        return [
            'period_start' => $start,
            'period_end' => $endDue->subDay(),
            'due_on' => $dueOn,
        ];
    }

    public function dueOn(CarbonInterface $periodStart): CarbonImmutable
    {
        $start = CarbonImmutable::instance($periodStart)->startOfDay();
        $rules = $this->rules->get();

        return $rules->dueMode === 'registration_date'
            ? $start
            : $this->clippedDueDate($start, $rules->dueDay);
    }

    private function clippedDueDate(CarbonImmutable $monthRef, int $dueDay): CarbonImmutable
    {
        $day = min($dueDay, $monthRef->daysInMonth);

        return $monthRef->setDay($day)->startOfDay();
    }
}
