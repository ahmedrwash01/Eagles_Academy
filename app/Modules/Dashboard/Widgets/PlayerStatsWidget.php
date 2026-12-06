<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Widgets;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;
use App\Modules\Players\Queries\PlayerSummary;

final readonly class PlayerStatsWidget implements DashboardWidget
{
    public function __construct(
        private PlayerSummary $players,
    ) {}

    public function key(): string
    {
        return 'player-stats';
    }

    public function page(): PageKey
    {
        return PageKey::Players;
    }

    public function slot(): WidgetSlot
    {
        return WidgetSlot::Stats;
    }

    public function order(): int
    {
        return 10;
    }

    public function view(): string
    {
        return 'dashboard::widgets.player-stats';
    }

    public function data(): array
    {
        return [
            'activeCount' => $this->players->activeCount(),
            'activatedThisMonth' => $this->players->activatedThisMonthCount(),
            'pendingCount' => $this->players->pendingCount(),
        ];
    }
}
