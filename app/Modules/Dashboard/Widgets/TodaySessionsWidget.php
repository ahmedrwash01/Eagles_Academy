<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Widgets;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;
use App\Modules\Training\Queries\TodaySessions;

final readonly class TodaySessionsWidget implements DashboardWidget
{
    public function __construct(
        private TodaySessions $todaySessions,
    ) {}

    public function key(): string
    {
        return 'today-sessions';
    }

    public function page(): PageKey
    {
        return PageKey::Schedule;
    }

    public function slot(): WidgetSlot
    {
        return WidgetSlot::Primary;
    }

    public function order(): int
    {
        return 20;
    }

    public function view(): string
    {
        return 'dashboard::widgets.today-sessions';
    }

    public function data(): array
    {
        return [
            'sessions' => $this->todaySessions->forToday(),
        ];
    }
}
