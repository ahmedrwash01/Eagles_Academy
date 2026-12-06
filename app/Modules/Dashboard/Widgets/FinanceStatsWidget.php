<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Widgets;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;
use App\Modules\Finance\Queries\MonthlyTotals;
use App\Modules\Shared\Support\Format;

final readonly class FinanceStatsWidget implements DashboardWidget
{
    public function __construct(
        private MonthlyTotals $monthlyTotals,
    ) {}

    public function key(): string
    {
        return 'finance-stats';
    }

    public function page(): PageKey
    {
        return PageKey::Finance;
    }

    public function slot(): WidgetSlot
    {
        return WidgetSlot::Stats;
    }

    public function order(): int
    {
        return 20;
    }

    public function view(): string
    {
        return 'dashboard::widgets.finance-stats';
    }

    public function data(): array
    {
        $totals = $this->monthlyTotals->currentAndPreviousMonth();

        return [
            'revenue' => Format::money($totals['revenue']),
            'expenses' => Format::money($totals['expenses']),
            'net' => Format::money($totals['net']),
            'netDelta' => $totals['net_delta'],
        ];
    }
}
