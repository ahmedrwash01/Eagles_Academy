<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Widgets;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;
use App\Modules\Finance\Queries\MonthlyTotals;
use App\Modules\Shared\Support\Format;

final readonly class RevenueChartWidget implements DashboardWidget
{
    public function __construct(
        private MonthlyTotals $monthlyTotals,
    ) {}

    public function key(): string
    {
        return 'revenue-chart';
    }

    public function page(): PageKey
    {
        return PageKey::Finance;
    }

    public function slot(): WidgetSlot
    {
        return WidgetSlot::Primary;
    }

    public function order(): int
    {
        return 10;
    }

    public function view(): string
    {
        return 'dashboard::widgets.revenue-chart';
    }

    public function data(): array
    {
        $months = $this->monthlyTotals->lastMonths(6);
        $hasData = false;

        $series = array_map(function (array $row) use (&$hasData): array {
            if ($row['revenue'] > 0 || $row['expenses'] > 0) {
                $hasData = true;
            }

            return [
                'label' => $row['label'],
                'primary' => $row['revenue'],
                'primary_label' => $row['revenue'] > 0 ? Format::compactMoney($row['revenue']) : '',
                'primary_formatted' => Format::money($row['revenue']),
                'secondary' => $row['expenses'],
                'secondary_formatted' => Format::money($row['expenses']),
            ];
        }, $months);

        return [
            'series' => $series,
            'hasData' => $hasData,
        ];
    }
}
